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

final class CommandStepPacket113 extends Packet113 implements Serverbound113{
	public const NETWORK_ID = 0x4F;

	public string $command = "";
	public string $overload = "";
	public int $unknown = 0;
	public int $currentStep = 0;
	public bool $done = false;
	public int $clientId = 0;
	public string $inputJson = "";
	public string $outputJson = "";
	public string $tail = "";

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->command = Serializer113::readString($in);
		$this->overload = Serializer113::readString($in);
		$this->unknown = VarInt::readUnsignedInt($in);
		$this->currentStep = VarInt::readUnsignedInt($in);
		$this->done = Serializer113::readBool($in);
		$this->clientId = Serializer113::readRuntimeId($in);
		$this->inputJson = Serializer113::readString($in);
		$this->outputJson = Serializer113::readString($in);
		$this->tail = $in->readByteArray($in->getUnreadLength());
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeString($out, $this->command);
		Serializer113::writeString($out, $this->overload);
		VarInt::writeUnsignedInt($out, $this->unknown);
		VarInt::writeUnsignedInt($out, $this->currentStep);
		Serializer113::writeBool($out, $this->done);
		Serializer113::writeRuntimeId($out, $this->clientId);
		Serializer113::writeString($out, $this->inputJson);
		Serializer113::writeString($out, $this->outputJson);
		$out->writeByteArray($this->tail);
	}
}
