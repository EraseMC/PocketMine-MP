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
use pmmp\encoding\LE;
use pmmp\encoding\VarInt;
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;

final class BossEventPacket113 extends Packet113 implements Clientbound113, Serverbound113{
	public const NETWORK_ID = 0x4C;

	public const TYPE_SHOW = 0;
	public const TYPE_REGISTER_PLAYER = 1;
	public const TYPE_HIDE = 2;
	public const TYPE_UNREGISTER_PLAYER = 3;
	public const TYPE_HEALTH_PERCENT = 4;
	public const TYPE_TITLE = 5;
	public const TYPE_UNKNOWN_6 = 6;
	public const TYPE_TEXTURE = 7;

	public int $boss = 0;
	public int $type = 0;
	public string $title = "";
	public float $health = 0.0;
	public int $unknown = 0;
	public int $color = 0;
	public int $overlay = 0;
	public int $player = 0;

	public static function create(int $boss, int $type, string $title, float $health, int $unknown, int $color, int $overlay, int $player) : self{
		$result = new self();
		$result->boss = $boss;
		$result->type = $type;
		$result->title = $title;
		$result->health = $health;
		$result->unknown = $unknown;
		$result->color = $color;
		$result->overlay = $overlay;
		$result->player = $player;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->boss = Serializer113::readUniqueId($in);
		$this->type = VarInt::readUnsignedInt($in);
		if($this->type === 0 || $this->type === 5){
			$this->title = Serializer113::readString($in);
		}
		if($this->type === 0 || $this->type === 4){
			$this->health = LE::readFloat($in);
		}
		if($this->type === 0 || $this->type === 6){
			$this->unknown = LE::readUnsignedShort($in);
		}
		if(in_array($this->type, [0, 6, 7], true)){
			$this->color = VarInt::readUnsignedInt($in);
			$this->overlay = VarInt::readUnsignedInt($in);
		}
		if($this->type === 1 || $this->type === 3){
			$this->player = Serializer113::readUniqueId($in);
		}
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeUniqueId($out, $this->boss);
		VarInt::writeUnsignedInt($out, $this->type);
		if($this->type === 0 || $this->type === 5){
			Serializer113::writeString($out, $this->title);
		}
		if($this->type === 0 || $this->type === 4){
			LE::writeFloat($out, $this->health);
		}
		if($this->type === 0 || $this->type === 6){
			LE::writeUnsignedShort($out, $this->unknown);
		}
		if(in_array($this->type, [0, 6, 7], true)){
			VarInt::writeUnsignedInt($out, $this->color);
			VarInt::writeUnsignedInt($out, $this->overlay);
		}
		if($this->type === 1 || $this->type === 3){
			Serializer113::writeUniqueId($out, $this->player);
		}
	}
}
