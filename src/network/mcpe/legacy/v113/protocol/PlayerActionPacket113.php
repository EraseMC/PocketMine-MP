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

final class PlayerActionPacket113 extends Packet113 implements Serverbound113{
	public const NETWORK_ID = 0x24;

	public const ACTION_START_BREAK = 0;
	public const ACTION_ABORT_BREAK = 1;
	public const ACTION_STOP_BREAK = 2;
	public const ACTION_RELEASE_ITEM = 5;
	public const ACTION_STOP_SLEEPING = 6;
	public const ACTION_RESPAWN = 7;
	public const ACTION_JUMP = 8;
	public const ACTION_START_SPRINT = 9;
	public const ACTION_STOP_SPRINT = 10;
	public const ACTION_START_SNEAK = 11;
	public const ACTION_STOP_SNEAK = 12;
	public const ACTION_DIMENSION_CHANGE = 13;
	public const ACTION_START_GLIDE = 15;
	public const ACTION_STOP_GLIDE = 16;
	public const ACTION_BUILD_DENIED = 17;
	public const ACTION_CONTINUE_BREAK = 18;
	public const UNKNOWN = -1;
	public const GET_UPDATED_BLOCK = 3;
	public const DROP_ITEM = 4;
	public const CHANGE_DEMENSION_ACK = 14;

	public int $entityRuntimeId = 0;
	public int $action = 0;
	public BlockPosition $position;
	public int $face = 0;

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->entityRuntimeId = Serializer113::readRuntimeId($in);
		$this->action = VarInt::readSignedInt($in);
		$this->position = Serializer113::readBlockPosition($in);
		$this->face = VarInt::readSignedInt($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeRuntimeId($out, $this->entityRuntimeId);
		VarInt::writeSignedInt($out, $this->action);
		Serializer113::writeBlockPosition($out, $this->position);
		VarInt::writeSignedInt($out, $this->face);
	}
}
