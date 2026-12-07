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

final class CommandBlockUpdatePacket113 extends Packet113 implements Serverbound113{
	public const NETWORK_ID = 0x50;

	public bool $block = false;
	public ?BlockPosition $position = null;
	public int $mode = 0;
	public bool $redstone = false;
	public bool $conditional = false;
	public int $cart = 0;
	public string $command = "";
	public string $lastOutput = "";
	public string $name = "";
	public bool $trackOutput = false;

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->block = Serializer113::readBool($in);
		if($this->block){
			$this->position = Serializer113::readBlockPosition($in);
			$this->mode = VarInt::readUnsignedInt($in);
			$this->redstone = Serializer113::readBool($in);
			$this->conditional = Serializer113::readBool($in);
		}
		if(!$this->block){
			$this->cart = Serializer113::readRuntimeId($in);
		}
		$this->command = Serializer113::readString($in);
		$this->lastOutput = Serializer113::readString($in);
		$this->name = Serializer113::readString($in);
		$this->trackOutput = Serializer113::readBool($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeBool($out, $this->block);
		if($this->block){
			Serializer113::writeBlockPosition($out, $this->position ?? throw new \InvalidArgumentException("Missing position"));
			VarInt::writeUnsignedInt($out, $this->mode);
			Serializer113::writeBool($out, $this->redstone);
			Serializer113::writeBool($out, $this->conditional);
		}
		if(!$this->block){
			Serializer113::writeRuntimeId($out, $this->cart);
		}
		Serializer113::writeString($out, $this->command);
		Serializer113::writeString($out, $this->lastOutput);
		Serializer113::writeString($out, $this->name);
		Serializer113::writeBool($out, $this->trackOutput);
	}
}
