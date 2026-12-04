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
use pmmp\encoding\VarInt;
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;

final class TextPacket113 extends Packet113 implements Clientbound113, Serverbound113{
	public const NETWORK_ID = 0x09;

	public const TYPE_RAW = 0;
	public const TYPE_CHAT = 1;
	public const TYPE_TRANSLATION = 2;
	public const TYPE_POPUP = 3;
	public const TYPE_TIP = 4;
	public const TYPE_SYSTEM = 5;
	public const TYPE_WHISPER = 6;
	public const TYPE_ANNOUNCEMENT = 7;

	public int $type = 0;
	public string $source = "";
	public string $message = "";
	/** @var list<string> */
	public array $parameters = [];

	/**
	 * @param list<string> $parameters
	 */
	public static function create(int $type, string $source, string $message, array $parameters) : self{
		$result = new self();
		$result->type = $type;
		$result->source = $source;
		$result->message = $message;
		$result->parameters = $parameters;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->type = Byte::readUnsigned($in);
		if(in_array($this->type, [self::TYPE_CHAT, self::TYPE_POPUP, self::TYPE_WHISPER, self::TYPE_ANNOUNCEMENT], true)){
			$this->source = Serializer113::readString($in);
		}
		$this->message = Serializer113::readString($in);
		if($this->type === self::TYPE_TRANSLATION){
			$this->parameters = Serializer113::readList($in, VarInt::readUnsignedInt($in), Serializer113::readString(...));
		}
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Byte::writeUnsigned($out, $this->type);
		if(in_array($this->type, [self::TYPE_CHAT, self::TYPE_POPUP, self::TYPE_WHISPER, self::TYPE_ANNOUNCEMENT], true)){
			Serializer113::writeString($out, $this->source);
		}
		Serializer113::writeString($out, $this->message);
		if($this->type === self::TYPE_TRANSLATION){
			Serializer113::writeList($out, $this->parameters, Serializer113::writeString(...));
		}
	}
}
