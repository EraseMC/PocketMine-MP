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

final class UpdateEquipPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x52;

	public int $windowId = 0;
	public int $windowType = 0;
	public int $unknown = 0;
	public int $entityUniqueId = 0;
	public string $namedTag = "";

	public static function create(int $windowId, int $windowType, int $unknown, int $entityUniqueId, string $namedTag) : self{
		$result = new self();
		$result->windowId = $windowId;
		$result->windowType = $windowType;
		$result->unknown = $unknown;
		$result->entityUniqueId = $entityUniqueId;
		$result->namedTag = $namedTag;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->windowId = Byte::readUnsigned($in);
		$this->windowType = Byte::readUnsigned($in);
		$this->unknown = VarInt::readSignedInt($in);
		$this->entityUniqueId = Serializer113::readUniqueId($in);
		$this->namedTag = $in->readByteArray($in->getUnreadLength());
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Byte::writeUnsigned($out, $this->windowId);
		Byte::writeUnsigned($out, $this->windowType);
		VarInt::writeSignedInt($out, $this->unknown);
		Serializer113::writeUniqueId($out, $this->entityUniqueId);
		$out->writeByteArray($this->namedTag);
	}
}
