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
use pmmp\encoding\LE;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;

final class MovePlayerPacket113 extends Packet113 implements Clientbound113, Serverbound113{
	public const NETWORK_ID = 0x13;

	public const MODE_NORMAL = 0;
	public const MODE_RESET = 1;
	public const MODE_TELEPORT = 2;
	public const MODE_PITCH = 3;

	public int $entityRuntimeId = 0;
	public Vector3 $position;
	public float $pitch = 0.0;
	public float $yaw = 0.0;
	public float $headYaw = 0.0;
	public int $mode = 0;
	public bool $onGround = false;
	public int $riding = 0;
	public int $cause = 0;
	public int $sourceType = 0;

	public static function create(int $entityRuntimeId, Vector3 $position, float $pitch, float $yaw, float $headYaw, int $mode, bool $onGround, int $riding, int $cause, int $sourceType) : self{
		$result = new self();
		$result->entityRuntimeId = $entityRuntimeId;
		$result->position = $position;
		$result->pitch = $pitch;
		$result->yaw = $yaw;
		$result->headYaw = $headYaw;
		$result->mode = $mode;
		$result->onGround = $onGround;
		$result->riding = $riding;
		$result->cause = $cause;
		$result->sourceType = $sourceType;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->entityRuntimeId = Serializer113::readRuntimeId($in);
		$this->position = Serializer113::readVector3f($in);
		$this->pitch = LE::readFloat($in);
		$this->yaw = LE::readFloat($in);
		$this->headYaw = LE::readFloat($in);
		$this->mode = Byte::readUnsigned($in);
		$this->onGround = Serializer113::readBool($in);
		$this->riding = Serializer113::readRuntimeId($in);
		if($this->mode === self::MODE_TELEPORT){
			$this->cause = LE::readSignedInt($in);
			$this->sourceType = LE::readSignedInt($in);
		}
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeRuntimeId($out, $this->entityRuntimeId);
		Serializer113::writeVector3f($out, $this->position);
		LE::writeFloat($out, $this->pitch);
		LE::writeFloat($out, $this->yaw);
		LE::writeFloat($out, $this->headYaw);
		Byte::writeUnsigned($out, $this->mode);
		Serializer113::writeBool($out, $this->onGround);
		Serializer113::writeRuntimeId($out, $this->riding);
		if($this->mode === self::MODE_TELEPORT){
			LE::writeSignedInt($out, $this->cause);
			LE::writeSignedInt($out, $this->sourceType);
		}
	}
}
