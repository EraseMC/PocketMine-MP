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
use PHPUnit\Framework\TestCase;
use pocketmine\block\inventory\EnderChestInventory;
use pocketmine\inventory\PlayerEnderInventory;
use pocketmine\inventory\PlayerInventory;
use pocketmine\network\mcpe\InventoryManager;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerOpenPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetDataPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetSlotPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\protocol\ContainerOpenPacket;
use pocketmine\network\mcpe\protocol\ContainerSetDataPacket;
use pocketmine\network\mcpe\protocol\types\BlockPosition;
use pocketmine\network\mcpe\protocol\types\inventory\WindowTypes;
use pocketmine\player\Player;
use pocketmine\world\Position;

final class ClassicWindowsTest extends TestCase{
	public function testFurnaceWorkbenchAndEnderChestWindowTypes() : void{
		$manager = $this->createMock(InventoryManager::class);
		$ender = new EnderChestInventory(new Position(1, 2, 3, null), new PlayerEnderInventory($this->createMock(ClassicWindowsTestPlayer::class)));
		$manager->method("locateWindowAndSlot")->willReturnMap([[4, 0, [$ender, 0]]]);
		$network = $this->createMock(NetworkSession::class);
		$network->method("getInvManager")->willReturn($manager);
		$session = new Legacy113Session($network);
		$pos = new BlockPosition(1, 2, 3);
		foreach([2 => [WindowTypes::FURNACE, 2], 3 => [WindowTypes::WORKBENCH, 1], 4 => [WindowTypes::CONTAINER, 0]] as $id => [$coreType, $wireType]){
			$encoded = $session->encode(ContainerOpenPacket::blockInv($id, $coreType, $pos));
			self::assertCount(1, $encoded);
			$open = new ContainerOpenPacket113();
			$open->decode(new ByteBufferReader($encoded[0]));
			self::assertSame($wireType, $open->type);
			self::assertSame($id, $open->windowId);
			self::assertEquals($pos, $open->position);
			if($wireType === ContainerOpenPacket113::TYPE_FURNACE){
				[$progress] = $session->encode(ContainerSetDataPacket::create($id, ContainerSetDataPacket::PROPERTY_FURNACE_SMELT_PROGRESS, 26));
				$property = new ContainerSetDataPacket113();
				$property->decode(new ByteBufferReader($progress));
				self::assertSame([2, 0, 26], [$property->windowId, $property->property, $property->value]);
				$session->encode(ContainerSetDataPacket::create($id, ContainerSetDataPacket::PROPERTY_FURNACE_REMAINING_FUEL_TIME, 800));
				[$fuel] = $session->encode(ContainerSetDataPacket::create($id, ContainerSetDataPacket::PROPERTY_FURNACE_MAX_FUEL_TIME, 1600));
				$property->decode(new ByteBufferReader($fuel));
				self::assertSame([2, 1, 100], [$property->windowId, $property->property, $property->value]);
			}
		}
		self::assertSame([], $session->encode(ContainerSetDataPacket::create(2, 0, 10)));
		self::assertSame([], $session->encode(ContainerOpenPacket::blockInv(5, WindowTypes::LOOM, $pos)));
	}

	public function testIdentityHotbarLinksSilentAndCorrectionOnlyResendsLinks() : void{
		$player = $this->createMock(ClassicWindowsTestPlayer::class);
		$player->method("getInventory")->willReturn(new PlayerInventory($player));
		$network = $this->createMock(NetworkSession::class);
		$network->method("getPlayer")->willReturn($player);
		$network->expects(self::exactly(9))->method("addToSendBuffer")->willReturnCallback(static function(string $buffer) : void{
			$packet = new ContainerSetSlotPacket113();
			$packet->decode(new ByteBufferReader($buffer));
			self::assertSame(0x7a, $packet->windowId);
			self::assertSame($packet->hotbarSlot + 9, $packet->slot);
		});
		$session = new Legacy113Session($network);
		for($index = 0; $index < 9; ++$index){
			$wire = ContainerSetSlotPacket113::create(0x7a, $index + 9, $index, new ItemStack113(1, 0, 1), 0);
			$session->handleBuffer($session->encodePacket($wire));
		}
		$wire = ContainerSetSlotPacket113::create(0x7a, 11, 0, new ItemStack113(1, 0, 1), 0);
		$session->handleBuffer($session->encodePacket($wire));
	}
}

class ClassicWindowsTestPlayer extends Player{
	public function __destruct(){}
}
