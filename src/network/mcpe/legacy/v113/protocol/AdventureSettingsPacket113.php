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

final class AdventureSettingsPacket113 extends Packet113 implements Clientbound113, Serverbound113{
	public const NETWORK_ID = 0x37;

	public const PERMISSION_NORMAL = 0;
	public const PERMISSION_OPERATOR = 1;
	public const PERMISSION_HOST = 2;
	public const PERMISSION_AUTOMATION = 3;
	public const PERMISSION_ADMIN = 4;
	public const FLAG_WORLD_IMMUTABLE = 1;
	public const FLAG_NO_PVP = 2;
	public const FLAG_NO_PVM = 4;
	public const FLAG_NO_MVP = 8;
	public const FLAG_SHOW_NAME_TAGS = 16;
	public const FLAG_AUTO_JUMP = 32;
	public const FLAG_ALLOW_FLIGHT = 64;
	public const FLAG_NO_CLIP = 128;
	public const FLAG_WORLD_BUILDER = 256;
	public const FLAG_IS_FLYING = 512;
	public const FLAG_MUTED = 1024;

	public int $flags = 0;
	public int $permission = 0;

	public static function create(int $flags, int $permission) : self{
		$result = new self();
		$result->flags = $flags;
		$result->permission = $permission;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->flags = VarInt::readUnsignedInt($in);
		$this->permission = VarInt::readUnsignedInt($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		VarInt::writeUnsignedInt($out, $this->flags);
		VarInt::writeUnsignedInt($out, $this->permission);
	}
}
