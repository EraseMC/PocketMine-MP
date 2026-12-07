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

final class ChangeDimensionPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x3D;

	public int $dimension = 0;
	public Vector3 $position;
	public bool $respawn = false;

	public static function create(int $dimension, Vector3 $position, bool $respawn) : self{
		$result = new self();
		$result->dimension = $dimension;
		$result->position = $position;
		$result->respawn = $respawn;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->dimension = VarInt::readSignedInt($in);
		$this->position = Serializer113::readVector3f($in);
		$this->respawn = Serializer113::readBool($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		VarInt::writeSignedInt($out, $this->dimension);
		Serializer113::writeVector3f($out, $this->position);
		Serializer113::writeBool($out, $this->respawn);
	}
}
