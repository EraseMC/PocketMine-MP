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
use pmmp\encoding\VarInt;
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;

final class AnimatePacket113 extends Packet113 implements Clientbound113, Serverbound113{
	public const NETWORK_ID = 0x2C;

	public const ACTION_SWING_ARM = 1;
	public const ACTION_STOP_SLEEP = 3;
	public const ACTION_CRITICAL_HIT = 4;

	public int $action = 0;
	public int $entityRuntimeId = 0;
	public float $rowTime = 0.0;

	public static function create(int $action, int $entityRuntimeId, float $rowTime) : self{
		$result = new self();
		$result->action = $action;
		$result->entityRuntimeId = $entityRuntimeId;
		$result->rowTime = $rowTime;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->action = VarInt::readSignedInt($in);
		$this->entityRuntimeId = Serializer113::readRuntimeId($in);
		if(($this->action & 0x80) !== 0){
			$this->rowTime = LE::readFloat($in);
		}
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		VarInt::writeSignedInt($out, $this->action);
		Serializer113::writeRuntimeId($out, $this->entityRuntimeId);
		if(($this->action & 0x80) !== 0){
			LE::writeFloat($out, $this->rowTime);
		}
	}
}
