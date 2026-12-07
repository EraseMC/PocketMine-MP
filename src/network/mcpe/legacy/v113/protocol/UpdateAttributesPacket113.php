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
use pocketmine\network\mcpe\legacy\v113\protocol\types\Attribute113;

final class UpdateAttributesPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x1E;

	public int $entityRuntimeId = 0;
	/** @var list<Attribute113> */
	public array $attributes = [];

	/**
	 * @param list<Attribute113> $attributes
	 */
	public static function create(int $entityRuntimeId, array $attributes) : self{
		$result = new self();
		$result->entityRuntimeId = $entityRuntimeId;
		$result->attributes = $attributes;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->entityRuntimeId = Serializer113::readRuntimeId($in);
		$this->attributes = Serializer113::readList($in, VarInt::readUnsignedInt($in), Serializer113::readAttribute(...));
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeRuntimeId($out, $this->entityRuntimeId);
		Serializer113::writeList($out, $this->attributes, Serializer113::writeAttribute(...));
	}
}
