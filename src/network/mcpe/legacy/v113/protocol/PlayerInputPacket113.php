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

final class PlayerInputPacket113 extends Packet113 implements Serverbound113{
	public const NETWORK_ID = 0x39;

	public float $motionX = 0.0;
	public float $motionY = 0.0;
	public bool $unknown1 = false;
	public bool $unknown2 = false;

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->motionX = LE::readFloat($in);
		$this->motionY = LE::readFloat($in);
		$this->unknown1 = Serializer113::readBool($in);
		$this->unknown2 = Serializer113::readBool($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		LE::writeFloat($out, $this->motionX);
		LE::writeFloat($out, $this->motionY);
		Serializer113::writeBool($out, $this->unknown1);
		Serializer113::writeBool($out, $this->unknown2);
	}
}
