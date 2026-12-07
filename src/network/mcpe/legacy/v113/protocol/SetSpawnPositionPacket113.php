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

final class SetSpawnPositionPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x2B;

	public const TYPE_PLAYER_SPAWN = 0;
	public const TYPE_WORLD_SPAWN = 1;

	public int $spawnType = 0;
	public BlockPosition $position;
	public bool $forced = false;

	public static function create(int $spawnType, BlockPosition $position, bool $forced) : self{
		$result = new self();
		$result->spawnType = $spawnType;
		$result->position = $position;
		$result->forced = $forced;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->spawnType = VarInt::readSignedInt($in);
		$this->position = Serializer113::readBlockPosition($in);
		$this->forced = Serializer113::readBool($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		VarInt::writeSignedInt($out, $this->spawnType);
		Serializer113::writeBlockPosition($out, $this->position);
		Serializer113::writeBool($out, $this->forced);
	}
}
