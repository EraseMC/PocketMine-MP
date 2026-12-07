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
use pmmp\encoding\LE;
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;

final class ResourcePackChunkDataPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x54;

	public string $packId = "";
	public int $chunkIndex = 0;
	public int $progress = 0;
	public string $data = "";

	public static function create(string $packId, int $chunkIndex, int $progress, string $data) : self{
		$result = new self();
		$result->packId = $packId;
		$result->chunkIndex = $chunkIndex;
		$result->progress = $progress;
		$result->data = $data;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->packId = Serializer113::readString($in);
		$this->chunkIndex = LE::readUnsignedInt($in);
		$this->progress = LE::readSignedLong($in);
		$this->data = Serializer113::readLongString($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeString($out, $this->packId);
		LE::writeUnsignedInt($out, $this->chunkIndex);
		LE::writeSignedLong($out, $this->progress);
		Serializer113::writeLongString($out, $this->data);
	}
}
