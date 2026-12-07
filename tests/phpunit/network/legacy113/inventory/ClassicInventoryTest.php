<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __  ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\inventory;

use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use pocketmine\block\VanillaBlocks;
use pocketmine\crafting\CraftingManager;
use pocketmine\crafting\ExactRecipeIngredient;
use pocketmine\crafting\FurnaceRecipe;
use pocketmine\crafting\FurnaceType;
use pocketmine\crafting\ShapedRecipe;
use pocketmine\crafting\ShapelessRecipe;
use pocketmine\crafting\ShapelessRecipeType;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\network\mcpe\legacy\v113\convert\ItemMap113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerClosePacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetSlotPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\CraftingDataPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\CraftingEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\DropItemPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MobEquipmentPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\Packet113;
use pocketmine\network\mcpe\legacy\v113\protocol\PacketPool113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use function count;

/** @phpstan-type Slots array<int, array<int, Item>> */
final class ClassicInventoryTest extends TestCase{
	/** @phpstan-var Slots */
	private array $server = [];
	/** @var list<ClassicInventoryTransaction> */
	private array $transactions = [];
	/** @var list<array{int, int}> */
	private array $repairs = [];
	private ClassicInventoryReconciler $reconciler;

	protected function setUp() : void{
		$this->reconciler = new ClassicInventoryReconciler(
			fn(int $window, int $slot) : ?Item => isset($this->server[$window]) && $slot >= 0 && $slot < 36 ?
				clone ($this->server[$window][$slot] ?? VanillaItems::AIR()) : null,
			function(int $window, int $slot, Item $item) : void{
				self::assertTrue(($this->server[$window][$slot] ?? VanillaItems::AIR())->equalsExact($item));
				$this->repairs[] = [$window, $slot];
			},
			function(ClassicInventoryTransaction $transaction) : bool{
				$balance = [];
				foreach($transaction->slots as $window => $slots){
					foreach($slots as $slot => [$old, $new]){
						self::assertTrue(($this->server[$window][$slot] ?? VanillaItems::AIR())->equalsExact($old));
						self::assertLessThanOrEqual($new->getMaxStackSize(), $new->getCount());
						self::add($balance, $old, 1);
						self::add($balance, $new, -1);
					}
				}
				if($transaction->drop !== null){
					self::add($balance, $transaction->drop, -1);
				}
				foreach([...$transaction->creates, ...($transaction->craft->results ?? [])] as $source){
					self::add($balance, $source, 1);
				}
				foreach([...$transaction->deletes, ...($transaction->craft->ingredients ?? [])] as $sink){
					self::add($balance, $sink, -1);
				}
				foreach($balance as [, $net]){
					self::assertSame(0, $net, "Unbalanced transaction");
				}
				foreach($transaction->slots as $window => $slots){
					foreach($slots as $slot => [, $new]){
						$this->server[$window][$slot] = $new;
					}
				}
				$this->transactions[] = $transaction;
				return true;
			}
		);
	}

	/** @param list<array{Item, int}> $balance */
	private static function add(array &$balance, Item $item, int $sign) : void{
		if($item->isNull()){
			return;
		}
		foreach($balance as $index => [$other, $count]){
			if($item->equals($other)){
				$balance[$index] = [$other, $count + $sign * $item->getCount()];
				return;
			}
		}
		$balance[] = [$item, $sign * $item->getCount()];
	}

	private static function slot(int $slot, int $id = 0, int $amount = 0, int $window = 0) : Packet113{
		return ContainerSetSlotPacket113::create($window, $slot, 0, new ItemStack113($id, 0, $amount), 0);
	}

	private static function drop(int $id, int $amount) : DropItemPacket113{
		$packet = new DropItemPacket113();
		$packet->item = new ItemStack113($id, 0, $amount);
		return $packet;
	}

	private function feed(Packet113 $packet, float $at) : void{
		$writer = new ByteBufferWriter();
		$packet->encode($writer);
		$reader = new ByteBufferReader($writer->getData());
		$decoded = (new PacketPool113())->getPacket($writer->getData()) ?? throw new \LogicException("Unknown test packet");
		$decoded->decode($reader);
		if($decoded instanceof ContainerSetSlotPacket113){
			$this->reconciler->setSlot($decoded->windowId, $decoded->slot, $decoded->item, $at);
		}elseif($decoded instanceof DropItemPacket113){
			$this->reconciler->drop($decoded->item, $at);
		}elseif($decoded instanceof ContainerClosePacket113){
			$this->reconciler->close();
		}else{
			self::assertInstanceOf(MobEquipmentPacket113::class, $decoded);
		}
	}

	/** @return iterable<string, array{array<int, Item>, list<Packet113>, array<int, Item>, int, int, int, bool}> */
	public static function captures() : iterable{
		$stone = VanillaBlocks::STONE()->asItem();
		$planks = VanillaBlocks::OAK_PLANKS()->asItem();
		$air = VanillaItems::AIR();
		$echo = static fn(int $slot, int $id, int $count) : MobEquipmentPacket113 =>
			MobEquipmentPacket113::create(2, new ItemStack113($id, 0, $count), $slot + 9, $slot, 0);
		$close = ContainerClosePacket113::create(0xff);
		yield '1 stack' => [[1 => $stone->setCount(64)], [self::slot(1), self::slot(4, 1, 64), $close], [1 => $air, 4 => $stone], 0, 0, 0, false];
		yield '2 half' => [[1 => $stone], [self::slot(1, 1, 32), self::slot(4, 1, 32), $close], [1 => (clone $stone)->setCount(32), 4 => (clone $stone)->setCount(32)], 0, 0, 0, false];
		yield '3 single placements' => [[1 => $stone], [self::slot(1), self::slot(4, 1, 1), self::slot(5, 1, 1), self::slot(7, 1, 1), self::slot(1, 1, 61), $close], [1 => (clone $stone)->setCount(61), 4 => (clone $stone)->setCount(1), 5 => (clone $stone)->setCount(1), 7 => (clone $stone)->setCount(1)], 0, 0, 0, false];
		yield '4 swap' => [[1 => $stone, 2 => $planks->setCount(32)], [self::slot(2), self::slot(1, 5, 32), self::slot(2, 1, 64), $close], [1 => $planks, 2 => $stone], 0, 0, 0, false];
		yield '5 hotbar' => [[2 => $planks], [self::slot(2), self::slot(29, 5, 32), self::slot(29), self::slot(1, 5, 32), $echo(1, 5, 32), $close], [1 => $planks, 2 => $air, 29 => $air], 0, 0, 0, false];
		yield '6 Q then echo' => [[1 => $stone], [self::drop(1, 1), self::slot(1, 1, 63), $echo(1, 1, 63)], [1 => (clone $stone)->setCount(63)], 1, 0, 0, false];
		yield '7 drop outside' => [[1 => $stone], [self::slot(1), $echo(1, 0, 0), self::drop(1, 64), $close], [1 => $air], 64, 0, 0, false];
		yield '8 close with cursor' => [[1 => $stone], [self::slot(1), $echo(1, 0, 0), self::drop(1, 64), $close], [1 => $air], 64, 0, 0, false];
		yield '9 creative create' => [[], [self::slot(4, 5, 64), $echo(4, 5, 64), $close], [4 => (clone $planks)->setCount(64)], 0, 64, 0, true];
		yield '10 creative shift' => [[2 => $planks], [self::slot(2, 5, 64), self::slot(4, 5, 32), $echo(4, 5, 32), $close], [2 => (clone $planks)->setCount(64), 4 => $planks], 0, 64, 0, true];
		yield '11 creative delete' => [[2 => $planks], [self::slot(2), self::slot(2), $close], [2 => $air], 0, 0, 32, true];
	}

	/**
	 * @param array<int, Item> $initial
	 * @param list<Packet113> $packets
	 * @param array<int, Item> $expected
	 */
	#[DataProvider('captures')]
	public function testNormalizedCaptureSteps(array $initial, array $packets, array $expected, int $dropped, int $created, int $deleted, bool $creative) : void{
		$this->server = [0 => $initial];
		$this->reconciler->setCreative($creative);
		$this->reconciler->setCatalog(['5:0' => VanillaBlocks::OAK_PLANKS()->asItem()]);
		foreach($packets as $i => $packet){
			$this->feed($packet, $i * 0.4);
		}
		foreach($expected as $slot => $item){
			self::assertTrue(($this->server[0][$slot] ?? VanillaItems::AIR())->equalsExact($item), "Unexpected slot $slot");
		}
		self::assertNotEmpty($this->transactions);
		self::assertSame([], $this->repairs);
		self::assertSame([$dropped, $created, $deleted], $this->totals());
	}

	/** @return array{int, int, int} */
	private function totals() : array{
		$drop = $create = $delete = 0;
		foreach($this->transactions as $tx){
			$drop += ($tx->drop !== null ? $tx->drop->getCount() : 0);
			foreach($tx->creates as $stack){
				$create += $stack->getCount();
			}
			foreach($tx->deletes as $stack){
				$delete += $stack->getCount();
			}
		}
		return [$drop, $create, $delete];
	}

	public function testChestCaptureSlotOrderAndExternalMutation() : void{
		$this->server = [0 => [3 => VanillaBlocks::OAK_PLANKS()->asItem()->setCount(32)], 2 => []];
		foreach([self::slot(3), self::slot(0, 5, 32, 2), self::slot(0, 0, 0, 2), self::slot(3, 5, 32), ContainerClosePacket113::create(2)] as $i => $packet){
			$this->feed($packet, 24.09 + $i * 0.66);
		}
		self::assertCount(2, $this->transactions);
		$this->feed(self::slot(3), 28.5);
		$this->server[0][3]->setCount(5);
		$this->feed(self::slot(0, 5, 32, 2), 29);
		self::assertCount(2, $this->transactions);
		self::assertSame([[0, 3], [2, 0]], $this->repairs);
	}

	public function testCraftingEventTwoGridsRemainderAndExactCatalog() : void{
		$manager = new CraftingManager();
		$planks = new ExactRecipeIngredient(VanillaBlocks::OAK_PLANKS()->asItem());
		$stick = new ExactRecipeIngredient(VanillaItems::STICK());
		$manager->registerShapedRecipe(new ShapedRecipe(['A','A'], ['A' => $planks], [VanillaItems::STICK()->setCount(4)]));
		$manager->registerShapedRecipe(new ShapedRecipe(['AAA',' B ',' B '], ['A' => $planks, 'B' => $stick], [VanillaItems::WOODEN_PICKAXE()]));
		$manager->registerShapelessRecipe(new ShapelessRecipe([$stick], [VanillaItems::RAW_IRON()], ShapelessRecipeType::CRAFTING));
		$manager->registerShapelessRecipe(new ShapelessRecipe([new ExactRecipeIngredient(VanillaItems::NETHERITE_INGOT())], [VanillaItems::COAL()], ShapelessRecipeType::CRAFTING));
		$manager->getFurnaceRecipeManager(FurnaceType::FURNACE)->register(new FurnaceRecipe(VanillaItems::IRON_INGOT(), new ExactRecipeIngredient(VanillaBlocks::IRON_ORE()->asItem())));
		$catalog = CraftingCatalog113::get($manager);
		$packet = new CraftingDataPacket113();
		$packet->decode(new ByteBufferReader($catalog->encoded()));
		self::assertCount(3, $packet->entries);
		[$sticks, $pickaxe, $furnace] = $packet->entries;
		self::assertSame(15, $furnace->inputId);
		self::assertSame(265, $furnace->output[0]->id);
		self::assertSame($catalog, CraftingCatalog113::get($manager));

		$this->server = [0 => [0 => VanillaBlocks::OAK_PLANKS()->asItem()->setCount(7)]];
		$this->feed(self::slot(0), 0.0);
		$this->feed(self::slot(1, 280, 8), 0.1);
		$event = new CraftingEventPacket113();
		$event->recipe = $sticks->uuid ?? throw new \LogicException("Missing recipe UUID");
		$event->type = $sticks->type;
		$event->input = $sticks->input;
		$event->output = [new ItemStack113(280, 0, 8)];
		$craft = $catalog->resolve($event, 2);
		self::assertNotNull($craft);
		$this->reconciler->craft($craft, 0.2);
		self::assertSame(2, $this->transactions[0]->craft?->repetitions);
		self::assertSame(3, $this->server[0][0]->getCount());
		self::assertSame(8, $this->server[0][1]->getCount());
		$this->feed(self::slot(0, 5, 3), 0.3);
		self::assertFalse($this->reconciler->isPending(0, 0));

		$event->windowId = 2;
		$event->recipe = $pickaxe->uuid ?? throw new \LogicException("Missing recipe UUID");
		$event->input = $pickaxe->input;
		$event->output = $pickaxe->output;
		self::assertNull($catalog->resolve($event, 2));
		$craft = $catalog->resolve($event, 3);
		self::assertNotNull($craft);
		$this->feed(self::slot(1, 280, 6), 1.2);
		$this->feed(self::slot(0), 1.3);
		$event->windowId = 0;
		$event->recipe = $sticks->uuid;
		$event->input = [];
		self::assertNull($catalog->resolve($event, 3, ["5:0" => 2, "280:0" => 2]));
		$craft = $catalog->resolve($event, 3, $this->reconciler->pendingIngredientCounts());
		self::assertNotNull($craft);
		$this->reconciler->craft($craft, 1.4);
		$this->feed(self::slot(2, 270, 1), 1.8);
		self::assertCount(2, $this->transactions);
		self::assertTrue($this->transactions[1]->slots[0][2][1]->equalsExact(VanillaItems::WOODEN_PICKAXE()));
	}

	public function testWireOnlyIdentityResolvesCoreNbtAndNewItems() : void{
		$rawIron = VanillaItems::RAW_IRON()->setCount(4)->setCustomName("trusted iron");
		self::assertSame(15, ItemMap113::toLegacy($rawIron)->id);
		self::assertSame(276, ItemMap113::toLegacy(VanillaItems::NETHERITE_SWORD())->id);
		$this->server = [0 => [1 => $rawIron]];
		$this->reconciler->setSlot(0, 1, new ItemStack113(0), 0);
		$this->reconciler->setSlot(0, 2, new ItemStack113(15, 0, 4, "untrusted client data"), 1);
		self::assertTrue($rawIron->equalsExact($this->transactions[0]->slots[0][2][1]));
	}

	public function testCreativeDelayAndSurvivalCursorTimeout() : void{
		$this->server = [0 => [0 => VanillaBlocks::STONE()->asItem()->setCount(5)]];
		$this->reconciler->setSlot(0, 0, new ItemStack113(0), 0);
		$this->reconciler->tick(29.9);
		self::assertSame([], $this->repairs);
		$this->reconciler->tick(30);
		self::assertSame([[0, 0]], $this->repairs);
		self::assertSame([], $this->transactions);

		$this->reconciler->setCreative(true);
		$this->reconciler->setCatalog(['1:0' => VanillaBlocks::STONE()->asItem()]);
		$this->reconciler->setSlot(0, 1, new ItemStack113(1, 0, 64), 31);
		$this->reconciler->tick(32.9);
		self::assertSame([], $this->transactions);
		$this->reconciler->tick(33);
		self::assertSame([0, 64, 0], $this->totals());
		$this->reconciler->setSlot(0, 1, new ItemStack113(0), 34);
		$this->reconciler->tick(37);
		self::assertSame([0, 64, 0], $this->totals());
		$this->reconciler->close();
		self::assertSame([0, 64, 64], $this->totals());
	}

	public function testRandomSurvivalSequencesConserveServerItems() : void{
		$random = new Randomizer(new Mt19937(113));
		$stone = VanillaBlocks::STONE()->asItem();
		$apple = VanillaItems::APPLE();
		$samples = [$stone, $apple, (clone $apple)->setCustomName("server NBT")];
		$wireIds = [0, 1, 260, 276, 650, -1];
		$committed = 0;
		for($sequence = 0; $sequence < 10_000; ++$sequence){
			$this->transactions = $this->repairs = [];
			$this->server = [0 => [0 => (clone $samples[0])->setCount(32), 1 => (clone $samples[1])->setCount(16)], 2 => [0 => (clone $samples[2])->setCount(16)]];
			$at = $sequence * 40.0;
			// A conserved prefix drives successes in addition to the invalid and deferred paths below.
			if($sequence % 3 === 0){
				$this->reconciler->setSlot(2, 2, new ItemStack113(1, 0, 2), $at);
				$this->reconciler->setSlot(0, 0, new ItemStack113(1, 0, 30), $at + 0.1);
			}
			$length = $random->getInt(4, 14);
			for($i = 1; $i <= $length; ++$i){
				$id = $wireIds[$random->getInt(0, count($wireIds) - 1)];
				$item = new ItemStack113($id, $random->getInt(0, 4) === 0 ? 1 : 0, $random->getInt(0, 78));
				$now = $at + $i * 0.15;
				switch($random->getInt(0, 7)){
					case 0:
					case 1:
						$this->reconciler->drop($item, $now);
						break;
					case 2:
						$this->reconciler->close();
						break;
					case 3:
						$this->feed(MobEquipmentPacket113::create(2, $item, 9, 0, 0), $now);
						break;
					default:
						$this->reconciler->setSlot($random->getInt(0, 1) * 2, $random->getInt(-1, 4), $item, $now);
						break;
				}
			}
			$this->reconciler->tick($at + 35.0);
			$committed += count($this->transactions);
			self::assertSame([0, 0], [$this->totals()[1], $this->totals()[2]]);
			$balance = [];
			foreach($this->server as $inventory){
				foreach($inventory as $item){
					self::add($balance, $item, 1);
				}
			}
			foreach($this->transactions as $tx){
				if($tx->drop !== null){
					self::add($balance, $tx->drop, 1);
				}
			}
			foreach($balance as [$item, $amount]){
				$start = $item->equals($stone) ? 32 : ($item->equals($samples[1]) || $item->equals($samples[2]) ? 16 : 0);
				self::assertSame($start, $amount);
			}
		}
		self::assertGreaterThanOrEqual(3334, $committed);
	}
}
