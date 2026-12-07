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

final class BlockEventPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x1B;

	public BlockPosition $position;
	public int $event = 0;
	public int $data = 0;

	public static function create(BlockPosition $position, int $event, int $data) : self{
		$result = new self();
		$result->position = $position;
		$result->event = $event;
		$result->data = $data;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->position = Serializer113::readBlockPosition($in);
		$this->event = VarInt::readSignedInt($in);
		$this->data = VarInt::readSignedInt($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeBlockPosition($out, $this->position);
		VarInt::writeSignedInt($out, $this->event);
		VarInt::writeSignedInt($out, $this->data);
	}
}
