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
use pmmp\encoding\VarInt;
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;
use pocketmine\network\mcpe\protocol\types\BlockPosition;

final class UpdateBlockPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x16;

	public const FLAG_NONE = 0b0000;
	public const FLAG_NEIGHBORS = 0b0001;
	public const FLAG_NETWORK = 0b0010;
	public const FLAG_NOGRAPHIC = 0b0100;
	public const FLAG_PRIORITY = 0b1000;
	public const FLAG_ALL = self::FLAG_NEIGHBORS | self::FLAG_NETWORK;
	public const FLAG_ALL_PRIORITY = self::FLAG_ALL | self::FLAG_PRIORITY;

	public BlockPosition $position;
	public int $blockId = 0;
	public int $flagsAndMeta = 0;

	public static function create(BlockPosition $position, int $blockId, int $flagsAndMeta) : self{
		$result = new self();
		$result->position = $position;
		$result->blockId = $blockId;
		$result->flagsAndMeta = $flagsAndMeta;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->position = Serializer113::readBlockPosition($in);
		$this->blockId = VarInt::readUnsignedInt($in);
		$this->flagsAndMeta = VarInt::readUnsignedInt($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeBlockPosition($out, $this->position);
		VarInt::writeUnsignedInt($out, $this->blockId);
		VarInt::writeUnsignedInt($out, $this->flagsAndMeta);
	}
}
