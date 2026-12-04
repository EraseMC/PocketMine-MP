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

final class AddPaintingPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x17;

	public int $entityUniqueId = 0;
	public int $entityRuntimeId = 0;
	public BlockPosition $position;
	public int $direction = 0;
	public string $title = "";

	public static function create(int $entityUniqueId, int $entityRuntimeId, BlockPosition $position, int $direction, string $title) : self{
		$result = new self();
		$result->entityUniqueId = $entityUniqueId;
		$result->entityRuntimeId = $entityRuntimeId;
		$result->position = $position;
		$result->direction = $direction;
		$result->title = $title;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->entityUniqueId = Serializer113::readUniqueId($in);
		$this->entityRuntimeId = Serializer113::readRuntimeId($in);
		$this->position = Serializer113::readBlockPosition($in);
		$this->direction = VarInt::readSignedInt($in);
		$this->title = Serializer113::readString($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeUniqueId($out, $this->entityUniqueId);
		Serializer113::writeRuntimeId($out, $this->entityRuntimeId);
		Serializer113::writeBlockPosition($out, $this->position);
		VarInt::writeSignedInt($out, $this->direction);
		Serializer113::writeString($out, $this->title);
	}
}
