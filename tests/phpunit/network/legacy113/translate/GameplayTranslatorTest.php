<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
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

namespace pocketmine\network\mcpe\legacy\v113\translate;

use pmmp\encoding\ByteBufferReader;
use PHPUnit\Framework\TestCase;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks;
use pocketmine\inventory\PlayerInventory;
use pocketmine\inventory\CreativeInventory;
use pocketmine\item\VanillaItems;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\convert\TypeConverter;
use pocketmine\network\mcpe\legacy\v113\convert\BlockMap113;
use pocketmine\network\mcpe\legacy\v113\protocol\AddItemEntityPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\BlockEntityDataPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\BlockEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetContentPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetSlotPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\LevelEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\LevelSoundEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MobEquipmentPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MoveEntityPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MovePlayerPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\PlayerActionPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\RemoveBlockPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\TakeItemEntityPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use pocketmine\network\mcpe\legacy\v113\protocol\UpdateBlockPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\UseItemPacket113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\handler\InGamePacketHandler;
use pocketmine\network\mcpe\InventoryManager;
use pocketmine\network\mcpe\protocol\AddItemActorPacket;
use pocketmine\network\mcpe\protocol\BlockActorDataPacket;
use pocketmine\network\mcpe\protocol\BlockEventPacket;
use pocketmine\network\mcpe\protocol\CreativeContentPacket;
use pocketmine\network\mcpe\protocol\InventoryContentPacket;
use pocketmine\network\mcpe\protocol\InventoryTransactionPacket;
use pocketmine\network\mcpe\protocol\LevelEventPacket;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\network\mcpe\protocol\MoveActorDeltaPacket;
use pocketmine\network\mcpe\protocol\PlayerActionPacket;
use pocketmine\network\mcpe\protocol\PlayerAuthInputPacket;
use pocketmine\network\mcpe\protocol\PlayStatusPacket;
use pocketmine\network\mcpe\protocol\serializer\NetworkNbtSerializer;
use pocketmine\network\mcpe\protocol\ServerboundPacket;
use pocketmine\network\mcpe\protocol\TakeItemActorPacket;
use pocketmine\network\mcpe\protocol\types\BlockPosition;
use pocketmine\network\mcpe\protocol\types\CacheableNbt;
use pocketmine\network\mcpe\protocol\types\inventory\ContainerIds;
use pocketmine\network\mcpe\protocol\types\inventory\CreativeItemEntry;
use pocketmine\network\mcpe\protocol\types\inventory\FullContainerName;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStack;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStackWrapper;
use pocketmine\network\mcpe\protocol\types\inventory\UseItemTransactionData;
use pocketmine\network\mcpe\protocol\types\LevelEvent;
use pocketmine\network\mcpe\protocol\types\LevelSoundEvent;
use pocketmine\network\mcpe\protocol\types\PlayerAction;
use pocketmine\network\mcpe\protocol\UpdateBlockPacket;
use pocketmine\player\Player;
use pocketmine\world\Position;
use pocketmine\world\World;
use function array_fill;
use function range;

final class GameplayTranslatorTest extends TestCase{
	public function testBreakAndUseAreUpgradedWithTheAuthoritativeHeldItem() : void{
		$world = $this->createMock(World::class);
		$world->method("isLoaded")->willReturn(true);
		$wool = VanillaBlocks::WOOL()->setColor(DyeColor::RED);
		$world->method("getBlockAt")->with(10, 64, 12)->willReturn($wool);
		$converter = TypeConverter::getInstance(BlockMap113::BASE_PROTOCOL);

		$player = $this->createMock(GameplayTranslatorTestPlayer::class);
		$player->method("getId")->willReturn(42);
		$player->method("getPosition")->willReturn(new Position(10, 65, 12, $world));
		$player->method("getWorld")->willReturn($world);
		$inventory = new PlayerInventory($player);
		$inventory->setHeldItemIndex(2);
		$inventory->setItemInHand(VanillaItems::DIAMOND_SWORD());
		$player->method("getInventory")->willReturn($inventory);
		$network = $this->createMock(NetworkSession::class);
		$network->method("getPlayer")->willReturn($player);
		$network->method("getTypeConverter")->willReturn($converter);
		$network->method("isConnected")->willReturn(true);
		$packets = [];
		$network->expects(self::exactly(7))->method("handleUpgradedPacket")->willReturnCallback(static function(ServerboundPacket $packet) use (&$packets) : void{
			$packets[] = $packet;
		});
		$session = new Legacy113Session($network);
		$position = new BlockPosition(10, 64, 12);
		foreach([
			PlayerActionPacket113::ACTION_START_BREAK,
			PlayerActionPacket113::ACTION_CONTINUE_BREAK,
			PlayerActionPacket113::ACTION_STOP_BREAK,
			PlayerActionPacket113::ACTION_ABORT_BREAK,
		] as $action){
			$legacy = new PlayerActionPacket113();
			$legacy->entityRuntimeId = 97;
			$legacy->action = $action;
			$legacy->position = $position;
			$legacy->face = Facing::NORTH;
			$session->handleBuffer($session->encodePacket($legacy));
		}

		$remove = new RemoveBlockPacket113();
		$remove->position = $position;
		$session->handleBuffer($session->encodePacket($remove));
		$use = new UseItemPacket113();
		$use->position = $position;
		$use->face = Facing::NORTH;
		$use->click = new Vector3(0.25, 0.5, 0);
		$use->playerPosition = new Vector3(10, 65, 12);
		$use->slot = 0;
		$use->item = new ItemStack113(262, 0, 64);
		$session->handleBuffer($session->encodePacket($use));
		$use->face = 255;
		$session->handleBuffer($session->encodePacket($use));
		$session->flushAirUse(); // no MovePlayer followed in this batch

		foreach([PlayerAction::START_BREAK, PlayerAction::CRACK_BREAK, PlayerAction::STOP_BREAK, PlayerAction::ABORT_BREAK] as $i => $action){
			$packet = $packets[$i];
			self::assertInstanceOf(PlayerActionPacket::class, $packet);
			self::assertSame($action, $packet->action);
			self::assertSame(42, $packet->actorRuntimeId);
			self::assertEquals($position, $packet->blockPosition);
			self::assertSame(Facing::NORTH, $packet->face);
		}
		foreach([UseItemTransactionData::ACTION_BREAK_BLOCK, UseItemTransactionData::ACTION_CLICK_BLOCK, UseItemTransactionData::ACTION_CLICK_AIR] as $i => $action){
			$packet = $packets[$i + 4];
			self::assertInstanceOf(InventoryTransactionPacket::class, $packet);
			$data = $packet->trData;
			self::assertInstanceOf(UseItemTransactionData::class, $data);
			self::assertSame($action, $data->getActionType());
			self::assertSame(2, $data->getHotbarSlot());
			self::assertEquals($converter->coreItemStackToNet($inventory->getItemInHand()), $data->getItemInHand()->getItemStack());
			self::assertEquals($position, $data->getBlockPosition());
			if($action === UseItemTransactionData::ACTION_CLICK_AIR){
				self::assertSame(-1, $data->getFace());
				self::assertSame(0, $data->getBlockRuntimeId());
			}else{
				self::assertSame(Facing::NORTH, $data->getFace());
				self::assertSame($converter->getBlockTranslator()->internalIdToNetworkId($wool->getStateId()), $data->getBlockRuntimeId());
			}
		}
	}

	public function testPearlUseAfterSelectingHotbarSlotWithPendingClientUpdate() : void{
		$converter = TypeConverter::getInstance(BlockMap113::BASE_PROTOCOL);
		$player = $this->createMock(GameplayTranslatorTestPlayer::class);
		$player->method("getId")->willReturn(42);
		$player->method("isAlive")->willReturn(true);
		$inventory = new PlayerInventory($player);
		$inventory->setItem(0, VanillaItems::DIAMOND_SWORD());
		$pearl = VanillaItems::ENDER_PEARL()->setCount(3);
		$inventory->setItem(1, $pearl);
		$player->method("getInventory")->willReturn($inventory);
		$network = $this->createMock(NetworkSession::class);
		$manager = $this->createMock(InventoryManager::class);
		$manager->method("locateWindowAndSlot")->with(0, 1)->willReturn([$inventory, 1]);
		$network->method("getInvManager")->willReturn($manager);
		$network->method("getHandler")->willReturn($this->createMock(InGamePacketHandler::class));
		$network->method("getPlayer")->willReturn($player);
		$network->method("getTypeConverter")->willReturn($converter);
		$network->method("isConnected")->willReturn(true);
		$network->expects(self::exactly(4))->method("handleUpgradedPacket")->willReturnCallback(static function(ServerboundPacket $packet) use ($inventory, $converter, $pearl) : void{
			if($packet instanceof MobEquipmentPacket){
				self::assertSame(1, $packet->hotbarSlot);
				$inventory->setHeldItemIndex($packet->hotbarSlot);
				return;
			}
			self::assertInstanceOf(InventoryTransactionPacket::class, $packet);
			$data = $packet->trData;
			self::assertInstanceOf(UseItemTransactionData::class, $data);
			self::assertSame(UseItemTransactionData::ACTION_CLICK_AIR, $data->getActionType());
			self::assertSame(1, $data->getHotbarSlot());
			self::assertEquals($converter->coreItemStackToNet($pearl), $data->getItemInHand()->getItemStack());
		});
		$network->expects(self::never())->method("addToSendBuffer");

		$session = new Legacy113Session($network);
		$clientPearl = new ItemStack113(368, 0, 2);
		$session->handleBuffer($session->encodePacket(ContainerSetSlotPacket113::create(0, 1, 0, $clientPearl, 0)));
		self::assertTrue($session->getClassicInventory()->getReconciler()->isPending(0, 1));
		$session->handleBuffer($session->encodePacket(MobEquipmentPacket113::create(42, $clientPearl, 10, 1, 0)));
		$use = new UseItemPacket113();
		$use->position = new BlockPosition(0, 0, 0);
		$use->face = -1;
		$use->click = Vector3::zero();
		$use->playerPosition = new Vector3(10, 65, 12);
		$use->slot = 1;
		$use->item = $clientPearl;
		$session->handleBuffer($session->encodePacket($use));
		$session->flushAirUse();

		// The recorded client also sent UseItem from slot 1 after switching away, with no second equip.
		$inventory->setHeldItemIndex(0);
		$session->handleBuffer($session->encodePacket($use));
		$session->flushAirUse();
	}

	public function testAirUseWaitsForTheRotationOfTheSameTick() : void{
		$converter = TypeConverter::getInstance(BlockMap113::BASE_PROTOCOL);
		$player = $this->createMock(GameplayTranslatorTestPlayer::class);
		$player->method("getId")->willReturn(42);
		$inventory = new PlayerInventory($player);
		$inventory->setItem(0, VanillaItems::SPLASH_POTION());
		$player->method("getInventory")->willReturn($inventory);
		$network = $this->createMock(NetworkSession::class);
		$network->method("getPlayer")->willReturn($player);
		$network->method("getTypeConverter")->willReturn($converter);
		$network->method("isConnected")->willReturn(true);
		/** @var \ArrayObject<int, class-string<ServerboundPacket>> $received */
		$received = new \ArrayObject();
		$network->method("handleUpgradedPacket")->willReturnCallback(static function(ServerboundPacket $packet) use ($received) : void{
			$received[] = $packet::class;
		});
		$session = new Legacy113Session($network);
		$session->markReady();

		$use = new UseItemPacket113();
		$use->position = new BlockPosition(0, 0, 0);
		$use->face = -1;
		$use->click = $use->playerPosition = Vector3::zero();
		$use->slot = 0;
		$use->item = new ItemStack113(438, 21, 1);
		$jump = new PlayerActionPacket113();
		$jump->entityRuntimeId = 42;
		$jump->action = PlayerActionPacket113::ACTION_JUMP;
		$jump->position = new BlockPosition(0, 0, 0);
		$move = MovePlayerPacket113::create(42, new Vector3(1, 65.62, 1), 89.0, 0, 0, MovePlayerPacket113::MODE_NORMAL, true, 0, 0, 0);

		// Recorded order of a throw right after looking down: UseItem, then that tick's movement.
		$session->handleBuffer($session->encodePacket($move));
		$received->exchangeArray([]);
		$session->handleBuffer($session->encodePacket($use));
		self::assertSame([], $received->getArrayCopy());
		$session->handleBuffer($session->encodePacket($jump));
		$session->handleBuffer($session->encodePacket($move));
		self::assertSame([PlayerAuthInputPacket::class, PlayerAuthInputPacket::class, InventoryTransactionPacket::class], $received->getArrayCopy());

		// Without movement in the batch, inventory packets must still see the throw first.
		$received->exchangeArray([]);
		$session->handleBuffer($session->encodePacket($use));
		$session->handleBuffer($session->encodePacket(MobEquipmentPacket113::create(42, $use->item, 9, 0, 0)));
		self::assertSame(InventoryTransactionPacket::class, $received->getArrayCopy()[0] ?? null);
	}

	public function testInventorySnapshotEquipmentAndCreativeCatalog() : void{
		$converter = TypeConverter::getInstance(BlockMap113::BASE_PROTOCOL);
		$player = $this->createMock(GameplayTranslatorTestPlayer::class);
		$player->method("getId")->willReturn(42);
		$player->method("isCreative")->willReturn(true);
		$creative = clone CreativeInventory::getInstance();
		$creative->clear();
		$creative->add(VanillaItems::NETHERITE_SWORD());
		$creative->add(VanillaItems::DIAMOND_SWORD());
		$player->method("getCreativeInventory")->willReturn($creative);
		$inventory = new PlayerInventory($player);
		$inventory->setItem(2, VanillaItems::NETHERITE_SWORD());
		$player->method("getInventory")->willReturn($inventory);
		$network = $this->createMock(NetworkSession::class);
		$network->method("getPlayer")->willReturn($player);
		$network->method("getTypeConverter")->willReturn($converter);
		$network->method("isConnected")->willReturn(true);
		$network->expects(self::once())->method("handleUpgradedPacket")->willReturnCallback(static function(ServerboundPacket $packet) : void{
			self::assertInstanceOf(MobEquipmentPacket::class, $packet);
			self::assertSame(42, $packet->actorRuntimeId);
			self::assertSame(2, $packet->hotbarSlot);
			self::assertSame(2, $packet->inventorySlot);
			self::assertSame(743, $packet->item->getItemStack()->getId());
		});
		$network->expects(self::never())->method("addToSendBuffer");

		$session = new Legacy113Session($network);
		$air = ItemStackWrapper::legacy(ItemStack::null());
		$sword = ItemStackWrapper::legacy($converter->coreItemStackToNet($inventory->getItem(2)));
		$items = array_fill(0, 36, $air);
		$items[2] = $sword;
		[$buffer] = $session->encode(InventoryContentPacket::create(0, $items, new FullContainerName(0), 0, $air));
		$content = new ContainerSetContentPacket113();
		$content->decode(new ByteBufferReader($buffer));
		self::assertSame(0, $content->windowId);
		self::assertSame(42, $content->target);
		self::assertCount(45, $content->slots);
		self::assertSame(range(9, 17), $content->hotbar);
		self::assertSame(276, $content->slots[2]->id);
		self::assertCount(1, $session->encode(PlayStatusPacket::create(PlayStatusPacket::PLAYER_SPAWN)));

		[$buffer] = $session->encode(MobEquipmentPacket::create(13, $sword, 2, 2, ContainerIds::INVENTORY));
		$held = new MobEquipmentPacket113();
		$held->decode(new ByteBufferReader($buffer));
		self::assertSame(13, $held->entityRuntimeId);
		self::assertSame(2, $held->inventorySlot);
		self::assertSame(276, $held->item->id);
		$session->handleBuffer($session->encodePacket(MobEquipmentPacket113::create(42, $held->item, 11, 2, 0)));
		$session->handleBuffer($session->encodePacket(ContainerSetSlotPacket113::create(0, 2, 0, new ItemStack113(0), 0)));

		[$buffer] = $session->encode(CreativeContentPacket::create([], [
			new CreativeItemEntry($creative->getItemIndex(VanillaItems::NETHERITE_SWORD()), $sword->getItemStack(), 0),
			new CreativeItemEntry($creative->getItemIndex(VanillaItems::DIAMOND_SWORD()), $converter->coreItemStackToNet(VanillaItems::DIAMOND_SWORD()), 0),
			new CreativeItemEntry(99999, new ItemStack(513, 0, 1, 0, ""), 0),
		]));
		$content->decode(new ByteBufferReader($buffer));
		self::assertSame(0x79, $content->windowId);
		self::assertCount(1, $content->slots);
		self::assertSame(276, $content->slots[0]->id);
	}

	public function testBlockUpdateBreakParticlesPlaceSoundAndSign() : void{
		$session = new Legacy113Session($this->createMock(NetworkSession::class));
		$converter = TypeConverter::getInstance(BlockMap113::BASE_PROTOCOL);
		$wool = VanillaBlocks::WOOL()->setColor(DyeColor::RED);
		$runtime = $converter->getBlockTranslator()->internalIdToNetworkId($wool->getStateId());
		$position = new BlockPosition(10, 64, 12);
		$vector = new Vector3(10, 64, 12);
		[$buffer] = $session->encode(UpdateBlockPacket::create($position, $runtime, UpdateBlockPacket::FLAG_NETWORK, UpdateBlockPacket::DATA_LAYER_NORMAL));
		$update = new UpdateBlockPacket113();
		$update->decode(new ByteBufferReader($buffer));
		self::assertEquals($position, $update->position);
		self::assertSame(35, $update->blockId);
		self::assertSame(0x2e, $update->flagsAndMeta);
		self::assertSame([], $session->encode(UpdateBlockPacket::create($position, $runtime, 0, UpdateBlockPacket::DATA_LAYER_LIQUID)));

		foreach([
			[LevelEvent::BLOCK_START_BREAK, 1024, 3600, 1024],
			[LevelEvent::BLOCK_STOP_BREAK, 0, 3601, 0],
			[LevelEvent::PARTICLE_DESTROY, $runtime, 2001, 35 | (14 << 8)],
			[LevelEvent::PARTICLE_PUNCH_BLOCK, $runtime | (Facing::NORTH << 24), 2014, 35 | (14 << 8) | (Facing::NORTH << 16)],
		] as [$modernId, $modernData, $legacyId, $legacyData]){
			[$buffer] = $session->encode(LevelEventPacket::create($modernId, $modernData, $vector));
			$event = new LevelEventPacket113();
			$event->decode(new ByteBufferReader($buffer));
			self::assertSame($legacyId, $event->event);
			self::assertSame($legacyData, $event->data);
		}

		[$buffer] = $session->encode(LevelSoundEventPacket::nonActorSound(LevelSoundEvent::PLACE, $vector, false, $runtime));
		$sound = new LevelSoundEventPacket113();
		$sound->decode(new ByteBufferReader($buffer));
		self::assertSame(5, $sound->sound);
		self::assertSame(35, $sound->extraData);
		self::assertSame(1, $sound->pitch);

		[$buffer] = $session->encode(BlockEventPacket::create($position, 1, 1));
		$chest = new BlockEventPacket113();
		$chest->decode(new ByteBufferReader($buffer));
		self::assertSame(1, $chest->event);
		self::assertSame(2, $chest->data);

		$tag = CompoundTag::create()->setString("id", "Sign")->setTag("FrontText", CompoundTag::create()->setString("Text", "hello\nworld"));
		[$buffer] = $session->encode(BlockActorDataPacket::create($position, new CacheableNbt($tag)));
		$tile = new BlockEntityDataPacket113();
		$tile->decode(new ByteBufferReader($buffer));
		$nbt = (new NetworkNbtSerializer())->read($tile->nbt)->mustGetCompoundTag();
		self::assertSame("hello", $nbt->getString("Text1"));
		self::assertSame("world", $nbt->getString("Text2"));
		self::assertSame(64, $nbt->getInt("y"));
	}

	public function testDroppedItemUsesEntityMovementAndPickupOrder() : void{
		$session = new Legacy113Session($this->createMock(NetworkSession::class));
		$stack = ItemStackWrapper::legacy(new ItemStack(262, 0, 3, 0, ""));
		[$buffer] = $session->encode(AddItemActorPacket::create(49, 49, $stack, new Vector3(1, 64, 2), null, [], false));
		$item = new AddItemEntityPacket113();
		$item->decode(new ByteBufferReader($buffer));
		self::assertSame(262, $item->item->id);
		self::assertSame(3, $item->item->count);
		self::assertSame(49, $item->entityRuntimeId);

		[$buffer] = $session->encode(MoveActorDeltaPacket::create(49, 2.0, null, null, null, null, null, true, false, false, false, 0));
		$move = new MoveEntityPacket113();
		$move->decode(new ByteBufferReader($buffer));
		self::assertEquals(new Vector3(2, 64, 2), $move->position);

		[$buffer] = $session->encode(TakeItemActorPacket::create(42, 49));
		$take = new TakeItemEntityPacket113();
		$take->decode(new ByteBufferReader($buffer));
		self::assertSame(49, $take->target);
		self::assertSame(42, $take->collector);
	}
}

class GameplayTranslatorTestPlayer extends Player{
	public function __destruct(){
		// PHPUnit does not double destructors, and the mock has no live player state to dispose.
	}
}
