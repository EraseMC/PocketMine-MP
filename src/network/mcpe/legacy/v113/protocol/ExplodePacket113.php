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
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;
use pocketmine\network\mcpe\protocol\types\BlockPosition;

final class ExplodePacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x18;

	public Vector3 $position;
	public int $radiusTimes32 = 0;
	/** @var list<BlockPosition> */
	public array $offsets = [];

	/**
	 * @param list<BlockPosition> $offsets
	 */
	public static function create(Vector3 $position, int $radiusTimes32, array $offsets) : self{
		$result = new self();
		$result->position = $position;
		$result->radiusTimes32 = $radiusTimes32;
		$result->offsets = $offsets;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->position = Serializer113::readVector3f($in);
		$this->radiusTimes32 = VarInt::readSignedInt($in);
		$this->offsets = Serializer113::readList($in, VarInt::readUnsignedInt($in), Serializer113::readSignedPosition(...));
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeVector3f($out, $this->position);
		VarInt::writeSignedInt($out, $this->radiusTimes32);
		Serializer113::writeList($out, $this->offsets, Serializer113::writeSignedPosition(...));
	}
}
