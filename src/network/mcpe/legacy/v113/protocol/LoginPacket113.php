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

use pmmp\encoding\BE;
use pmmp\encoding\Byte;
use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;

final class LoginPacket113 extends Packet113 implements Serverbound113{
	public const NETWORK_ID = 0x01;

	public const EDITION_POCKET = 0;

	public int $protocol = 0;
	public int $gameEdition = 0;
	public string $chainJson = "";
	public string $clientDataJwt = "";

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->protocol = BE::readSignedInt($in);
		$this->gameEdition = Byte::readUnsigned($in);
		$body = new ByteBufferReader(Serializer113::readString($in));
		$this->chainJson = Serializer113::readLongString($body);
		$this->clientDataJwt = Serializer113::readLongString($body);
		if($body->getUnreadLength() !== 0){
			throw new \UnexpectedValueException("Trailing login data");
		}
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		BE::writeSignedInt($out, $this->protocol);
		Byte::writeUnsigned($out, $this->gameEdition);
		$body = new ByteBufferWriter();
		Serializer113::writeLongString($body, $this->chainJson);
		Serializer113::writeLongString($body, $this->clientDataJwt);
		Serializer113::writeString($out, $body->getData());
	}
}
