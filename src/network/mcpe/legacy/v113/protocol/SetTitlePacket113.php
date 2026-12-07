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

final class SetTitlePacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x59;

	public const TYPE_CLEAR_TITLE = 0;
	public const TYPE_RESET_TITLE = 1;
	public const TYPE_SET_TITLE = 2;
	public const TYPE_SET_SUBTITLE = 3;
	public const TYPE_SET_ACTIONBAR_MESSAGE = 4;
	public const TYPE_SET_ANIMATION_TIMES = 5;

	public int $type = 0;
	public string $text = "";
	public int $fadeIn = 0;
	public int $stay = 0;
	public int $fadeOut = 0;

	public static function create(int $type, string $text, int $fadeIn, int $stay, int $fadeOut) : self{
		$result = new self();
		$result->type = $type;
		$result->text = $text;
		$result->fadeIn = $fadeIn;
		$result->stay = $stay;
		$result->fadeOut = $fadeOut;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->type = VarInt::readSignedInt($in);
		$this->text = Serializer113::readString($in);
		$this->fadeIn = VarInt::readSignedInt($in);
		$this->stay = VarInt::readSignedInt($in);
		$this->fadeOut = VarInt::readSignedInt($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		VarInt::writeSignedInt($out, $this->type);
		Serializer113::writeString($out, $this->text);
		VarInt::writeSignedInt($out, $this->fadeIn);
		VarInt::writeSignedInt($out, $this->stay);
		VarInt::writeSignedInt($out, $this->fadeOut);
	}
}
