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

use Ramsey\Uuid\UuidInterface;
use pmmp\encoding\Byte;
use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use pmmp\encoding\VarInt;
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;

final class CraftingEventPacket113 extends Packet113 implements Serverbound113{
	public const NETWORK_ID = 0x36;

	public int $windowId = 0;
	public int $type = 0;
	public UuidInterface $recipe;
	/** @var list<ItemStack113> */
	public array $input = [];
	/** @var list<ItemStack113> */
	public array $output = [];

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->windowId = Byte::readUnsigned($in);
		$this->type = VarInt::readSignedInt($in);
		$this->recipe = Serializer113::readUuid($in);
		$this->input = Serializer113::readList($in, VarInt::readUnsignedInt($in), Serializer113::readItem(...));
		$this->output = Serializer113::readList($in, VarInt::readUnsignedInt($in), Serializer113::readItem(...));
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Byte::writeUnsigned($out, $this->windowId);
		VarInt::writeSignedInt($out, $this->type);
		Serializer113::writeUuid($out, $this->recipe);
		Serializer113::writeList($out, $this->input, Serializer113::writeItem(...));
		Serializer113::writeList($out, $this->output, Serializer113::writeItem(...));
	}
}
