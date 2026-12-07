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
use pmmp\encoding\VarInt;
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;

final class ContainerSetSlotPacket113 extends Packet113 implements Clientbound113, Serverbound113{
	public const NETWORK_ID = 0x32;

	public int $windowId = 0;
	public int $slot = 0;
	public int $hotbarSlot = 0;
	public ItemStack113 $item;
	public int $selectSlot = 0;

	public static function create(int $windowId, int $slot, int $hotbarSlot, ItemStack113 $item, int $selectSlot) : self{
		$result = new self();
		$result->windowId = $windowId;
		$result->slot = $slot;
		$result->hotbarSlot = $hotbarSlot;
		$result->item = $item;
		$result->selectSlot = $selectSlot;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->windowId = Byte::readUnsigned($in);
		$this->slot = VarInt::readSignedInt($in);
		$this->hotbarSlot = VarInt::readSignedInt($in);
		$this->item = Serializer113::readItem($in);
		$this->selectSlot = Byte::readUnsigned($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Byte::writeUnsigned($out, $this->windowId);
		VarInt::writeSignedInt($out, $this->slot);
		VarInt::writeSignedInt($out, $this->hotbarSlot);
		Serializer113::writeItem($out, $this->item);
		Byte::writeUnsigned($out, $this->selectSlot);
	}
}
