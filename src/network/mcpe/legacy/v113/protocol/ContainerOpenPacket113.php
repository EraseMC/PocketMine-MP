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

namespace pocketmine\network\mcpe\legacy\v113\protocol;

use pmmp\encoding\Byte;
use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;
use pocketmine\network\mcpe\protocol\types\BlockPosition;

final class ContainerOpenPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x30;

	public const TYPE_INVENTORY = -1;
	public const TYPE_CONTAINER = 0;
	public const TYPE_WORKBENCH = 1;
	public const TYPE_FURNACE = 2;
	public const TYPE_ENCHANTMENT = 3;
	public const TYPE_BREWING_STAND = 4;
	public const TYPE_ANVIL = 5;
	public const TYPE_DISPENSER = 6;
	public const TYPE_DROPPER = 7;
	public const TYPE_HOPPER = 8;
	public const TYPE_CAULDRON = 9;
	public const TYPE_MINECART_CHEST = 10;
	public const TYPE_MINECART_HOPPER = 11;
	public const TYPE_HORSE = 12;
	public const TYPE_BEACON = 13;
	public const TYPE_STRUCTURE_EDITOR = 14;
	public const TYPE_TRADING = 15;
	public const TYPE_COMMAND_BLOCK = 16;

	public int $windowId = 0;
	public int $type = 0;
	public BlockPosition $position;
	public int $entityUniqueId = 0;

	public static function create(int $windowId, int $type, BlockPosition $position, int $entityUniqueId) : self{
		$result = new self();
		$result->windowId = $windowId;
		$result->type = $type;
		$result->position = $position;
		$result->entityUniqueId = $entityUniqueId;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->windowId = Byte::readUnsigned($in);
		$this->type = Byte::readSigned($in);
		$this->position = Serializer113::readBlockPosition($in);
		$this->entityUniqueId = Serializer113::readUniqueId($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Byte::writeUnsigned($out, $this->windowId);
		Byte::writeSigned($out, $this->type);
		Serializer113::writeBlockPosition($out, $this->position);
		Serializer113::writeUniqueId($out, $this->entityUniqueId);
	}
}
