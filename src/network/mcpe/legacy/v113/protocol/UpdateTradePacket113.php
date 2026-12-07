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

final class UpdateTradePacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x51;

	public int $windowId = 0;
	public int $windowType = 0;
	public int $unknown1 = 0;
	public int $unknown2 = 0;
	public bool $willing = false;
	public int $trader = 0;
	public int $player = 0;
	public string $displayName = "";
	public string $offers = "";

	public static function create(int $windowId, int $windowType, int $unknown1, int $unknown2, bool $willing, int $trader, int $player, string $displayName, string $offers) : self{
		$result = new self();
		$result->windowId = $windowId;
		$result->windowType = $windowType;
		$result->unknown1 = $unknown1;
		$result->unknown2 = $unknown2;
		$result->willing = $willing;
		$result->trader = $trader;
		$result->player = $player;
		$result->displayName = $displayName;
		$result->offers = $offers;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->windowId = Byte::readUnsigned($in);
		$this->windowType = Byte::readUnsigned($in);
		$this->unknown1 = VarInt::readSignedInt($in);
		$this->unknown2 = VarInt::readSignedInt($in);
		$this->willing = Serializer113::readBool($in);
		$this->trader = Serializer113::readUniqueId($in);
		$this->player = Serializer113::readUniqueId($in);
		$this->displayName = Serializer113::readString($in);
		$this->offers = $in->readByteArray($in->getUnreadLength());
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Byte::writeUnsigned($out, $this->windowId);
		Byte::writeUnsigned($out, $this->windowType);
		VarInt::writeSignedInt($out, $this->unknown1);
		VarInt::writeSignedInt($out, $this->unknown2);
		Serializer113::writeBool($out, $this->willing);
		Serializer113::writeUniqueId($out, $this->trader);
		Serializer113::writeUniqueId($out, $this->player);
		Serializer113::writeString($out, $this->displayName);
		$out->writeByteArray($this->offers);
	}
}
