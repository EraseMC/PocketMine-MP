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

final class TransferPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x56;

	public string $address = "";
	public int $port = 0;

	public static function create(string $address, int $port) : self{
		$result = new self();
		$result->address = $address;
		$result->port = $port;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->address = Serializer113::readString($in);
		$this->port = LE::readUnsignedShort($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeString($out, $this->address);
		LE::writeUnsignedShort($out, $this->port);
	}
}
