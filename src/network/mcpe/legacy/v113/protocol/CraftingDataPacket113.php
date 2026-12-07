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
use pocketmine\network\mcpe\legacy\v113\protocol\types\Recipe113;

final class CraftingDataPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x35;

	public const ENTRY_SHAPELESS = 0;
	public const ENTRY_SHAPED = 1;
	public const ENTRY_FURNACE = 2;
	public const ENTRY_FURNACE_DATA = 3;
	public const ENTRY_MULTI = 4;
	public const ENTRY_SHULKER_BOX = 5;

	/** @var list<Recipe113> */
	public array $entries = [];
	public bool $clean = false;

	/**
	 * @param list<Recipe113> $entries
	 */
	public static function create(array $entries, bool $clean) : self{
		$result = new self();
		$result->entries = $entries;
		$result->clean = $clean;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->entries = Serializer113::readList($in, VarInt::readUnsignedInt($in), Serializer113::readRecipe(...));
		$this->clean = Serializer113::readBool($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeList($out, $this->entries, Serializer113::writeRecipe(...));
		Serializer113::writeBool($out, $this->clean);
	}
}
