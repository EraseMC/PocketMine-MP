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
use pocketmine\network\mcpe\protocol\types\BlockPosition;

final class PlaySoundPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x57;

	public string $soundName = "";
	public BlockPosition $positionTimesEight;
	public float $volume = 0.0;
	public float $pitch = 0.0;

	public static function create(string $soundName, BlockPosition $positionTimesEight, float $volume, float $pitch) : self{
		$result = new self();
		$result->soundName = $soundName;
		$result->positionTimesEight = $positionTimesEight;
		$result->volume = $volume;
		$result->pitch = $pitch;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->soundName = Serializer113::readString($in);
		$this->positionTimesEight = Serializer113::readBlockPosition($in);
		$this->volume = LE::readFloat($in);
		$this->pitch = LE::readFloat($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeString($out, $this->soundName);
		Serializer113::writeBlockPosition($out, $this->positionTimesEight);
		LE::writeFloat($out, $this->volume);
		LE::writeFloat($out, $this->pitch);
	}
}
