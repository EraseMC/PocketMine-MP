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
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use pocketmine\network\mcpe\protocol\types\BlockPosition;

final class UseItemPacket113 extends Packet113 implements Serverbound113{
	public const NETWORK_ID = 0x23;

	public BlockPosition $position;
	public int $blockId = 0;
	public int $face = 0;
	public Vector3 $click;
	public Vector3 $playerPosition;
	public int $slot = 0;
	public ItemStack113 $item;

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->position = Serializer113::readBlockPosition($in);
		$this->blockId = VarInt::readUnsignedInt($in);
		$this->face = VarInt::readSignedInt($in);
		$this->click = Serializer113::readVector3f($in);
		$this->playerPosition = Serializer113::readVector3f($in);
		$this->slot = VarInt::readSignedInt($in);
		$this->item = Serializer113::readItem($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeBlockPosition($out, $this->position);
		VarInt::writeUnsignedInt($out, $this->blockId);
		VarInt::writeSignedInt($out, $this->face);
		Serializer113::writeVector3f($out, $this->click);
		Serializer113::writeVector3f($out, $this->playerPosition);
		VarInt::writeSignedInt($out, $this->slot);
		Serializer113::writeItem($out, $this->item);
	}
}
