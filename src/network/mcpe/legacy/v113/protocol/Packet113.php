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

abstract class Packet113{
	public const NETWORK_ID = -1;

	final public function pid() : int{
		return static::NETWORK_ID;
	}

	final public function getName() : string{
		return (new \ReflectionClass($this))->getShortName();
	}

	final public function decode(ByteBufferReader $in) : void{
		$id = Byte::readUnsigned($in);
		if($id !== static::NETWORK_ID){
			throw new \UnexpectedValueException("Unexpected packet ID $id for " . $this->getName());
		}
		$this->decodePayload($in);
	}

	final public function encode(ByteBufferWriter $out) : void{
		Byte::writeUnsigned($out, static::NETWORK_ID);
		$this->encodePayload($out);
	}

	abstract protected function decodePayload(ByteBufferReader $in) : void;

	abstract protected function encodePayload(ByteBufferWriter $out) : void;
}
