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

final class EventPacket113 extends Packet113 implements Clientbound113, Serverbound113{
	public const NETWORK_ID = 0x41;

	public const TYPE_ACHIEVEMENT_AWARDED = 0;
	public const TYPE_ENTITY_INTERACT = 1;
	public const TYPE_PORTAL_BUILT = 2;
	public const TYPE_PORTAL_USED = 3;
	public const TYPE_MOB_KILLED = 4;
	public const TYPE_CAULDRON_USED = 5;
	public const TYPE_PLAYER_DEATH = 6;
	public const TYPE_BOSS_KILLED = 7;
	public const TYPE_AGENT_COMMAND = 8;
	public const TYPE_AGENT_CREATED = 9;

	public int $player = 0;
	public int $eventData = 0;
	public int $type = 0;
	public string $tail = "";

	public static function create(int $player, int $eventData, int $type, string $tail) : self{
		$result = new self();
		$result->player = $player;
		$result->eventData = $eventData;
		$result->type = $type;
		$result->tail = $tail;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->player = Serializer113::readRuntimeId($in);
		$this->eventData = VarInt::readSignedInt($in);
		$this->type = Byte::readUnsigned($in);
		$this->tail = $in->readByteArray($in->getUnreadLength());
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeRuntimeId($out, $this->player);
		VarInt::writeSignedInt($out, $this->eventData);
		Byte::writeUnsigned($out, $this->type);
		$out->writeByteArray($this->tail);
	}
}
