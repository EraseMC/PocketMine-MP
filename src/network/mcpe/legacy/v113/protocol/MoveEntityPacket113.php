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
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;

final class MoveEntityPacket113 extends Packet113 implements Clientbound113, Serverbound113{
	public const NETWORK_ID = 0x12;

	public int $entityRuntimeId = 0;
	public Vector3 $position;
	public float $pitch = 0.0;
	public float $headYaw = 0.0;
	public float $yaw = 0.0;
	public bool $onGround = false;
	public bool $teleported = false;

	public static function create(int $entityRuntimeId, Vector3 $position, float $pitch, float $headYaw, float $yaw, bool $onGround, bool $teleported) : self{
		$result = new self();
		$result->entityRuntimeId = $entityRuntimeId;
		$result->position = $position;
		$result->pitch = $pitch;
		$result->headYaw = $headYaw;
		$result->yaw = $yaw;
		$result->onGround = $onGround;
		$result->teleported = $teleported;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->entityRuntimeId = Serializer113::readRuntimeId($in);
		$this->position = Serializer113::readVector3f($in);
		$this->pitch = Serializer113::readByteAngle($in);
		$this->headYaw = Serializer113::readByteAngle($in);
		$this->yaw = Serializer113::readByteAngle($in);
		$this->onGround = Serializer113::readBool($in);
		$this->teleported = Serializer113::readBool($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeRuntimeId($out, $this->entityRuntimeId);
		Serializer113::writeVector3f($out, $this->position);
		Serializer113::writeByteAngle($out, $this->pitch);
		Serializer113::writeByteAngle($out, $this->headYaw);
		Serializer113::writeByteAngle($out, $this->yaw);
		Serializer113::writeBool($out, $this->onGround);
		Serializer113::writeBool($out, $this->teleported);
	}
}
