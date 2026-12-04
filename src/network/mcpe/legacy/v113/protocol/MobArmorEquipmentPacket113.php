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

use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;

final class MobArmorEquipmentPacket113 extends Packet113 implements Clientbound113, Serverbound113{
	public const NETWORK_ID = 0x20;

	public int $entityRuntimeId = 0;
	public ItemStack113 $helmet;
	public ItemStack113 $chest;
	public ItemStack113 $legs;
	public ItemStack113 $boots;

	public static function create(int $entityRuntimeId, ItemStack113 $helmet, ItemStack113 $chest, ItemStack113 $legs, ItemStack113 $boots) : self{
		$result = new self();
		$result->entityRuntimeId = $entityRuntimeId;
		$result->helmet = $helmet;
		$result->chest = $chest;
		$result->legs = $legs;
		$result->boots = $boots;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->entityRuntimeId = Serializer113::readRuntimeId($in);
		$this->helmet = Serializer113::readItem($in);
		$this->chest = Serializer113::readItem($in);
		$this->legs = Serializer113::readItem($in);
		$this->boots = Serializer113::readItem($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeRuntimeId($out, $this->entityRuntimeId);
		Serializer113::writeItem($out, $this->helmet);
		Serializer113::writeItem($out, $this->chest);
		Serializer113::writeItem($out, $this->legs);
		Serializer113::writeItem($out, $this->boots);
	}
}
