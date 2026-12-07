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
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;

final class ContainerSetContentPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x34;

	public const WINDOW_NONE = -1;
	public const WINDOW_INVENTORY = 0;
	public const WINDOW_FIRST = 1;
	public const WINDOW_LAST = 100;
	public const WINDOW_OFFHAND = 119;
	public const WINDOW_ARMOR = 120;
	public const WINDOW_CREATIVE = 121;
	public const WINDOW_HOTBAR = 122;
	public const WINDOW_FIXED_INVENTORY = 123;

	public int $windowId = 0;
	public int $target = 0;
	/** @var list<ItemStack113> */
	public array $slots = [];
	/** @var list<int> */
	public array $hotbar = [];

	/**
	 * @param list<ItemStack113> $slots
	 * @param list<int> $hotbar
	 */
	public static function create(int $windowId, int $target, array $slots, array $hotbar) : self{
		$result = new self();
		$result->windowId = $windowId;
		$result->target = $target;
		$result->slots = $slots;
		$result->hotbar = $hotbar;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->windowId = VarInt::readUnsignedInt($in);
		$this->target = Serializer113::readUniqueId($in);
		$this->slots = Serializer113::readList($in, VarInt::readUnsignedInt($in), Serializer113::readItem(...));
		$this->hotbar = Serializer113::readList($in, VarInt::readUnsignedInt($in), VarInt::readSignedInt(...));
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		VarInt::writeUnsignedInt($out, $this->windowId);
		Serializer113::writeUniqueId($out, $this->target);
		Serializer113::writeList($out, $this->slots, Serializer113::writeItem(...));
		Serializer113::writeList($out, $this->hotbar, VarInt::writeSignedInt(...));
	}
}
