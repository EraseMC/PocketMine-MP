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
use pocketmine\network\mcpe\legacy\v113\protocol\types\PackRef113;

final class ResourcePackStackPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x07;

	public bool $required = false;
	/** @var list<PackRef113> */
	public array $behaviorPacks = [];
	/** @var list<PackRef113> */
	public array $resourcePacks = [];

	/**
	 * @param list<PackRef113> $behaviorPacks
	 * @param list<PackRef113> $resourcePacks
	 */
	public static function create(bool $required, array $behaviorPacks, array $resourcePacks) : self{
		$result = new self();
		$result->required = $required;
		$result->behaviorPacks = $behaviorPacks;
		$result->resourcePacks = $resourcePacks;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->required = Serializer113::readBool($in);
		$this->behaviorPacks = Serializer113::readList($in, VarInt::readUnsignedInt($in), Serializer113::readPackRef(...));
		$this->resourcePacks = Serializer113::readList($in, VarInt::readUnsignedInt($in), Serializer113::readPackRef(...));
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeBool($out, $this->required);
		Serializer113::writeList($out, $this->behaviorPacks, Serializer113::writePackRef(...));
		Serializer113::writeList($out, $this->resourcePacks, Serializer113::writePackRef(...));
	}
}
