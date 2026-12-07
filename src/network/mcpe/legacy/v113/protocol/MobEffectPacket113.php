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

final class MobEffectPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x1D;

	public const EVENT_ADD = 1;
	public const EVENT_MODIFY = 2;
	public const EVENT_REMOVE = 3;
	public const EFFECT_SPEED = 1;
	public const EFFECT_SLOWNESS = 2;
	public const EFFECT_HASTE = 3;
	public const EFFECT_FATIGUE = 4;
	public const EFFECT_STRENGTH = 5;
	public const EFFECT_INSTANT_HEALTH = 6;
	public const EFFECT_INSTANT_DAMAGE = 7;
	public const EFFECT_JUMP = 8;
	public const EFFECT_NAUSEA = 9;
	public const EFFECT_REGENERATION = 10;
	public const EFFECT_DAMAGE_RESISTANCE = 11;
	public const EFFECT_FIRE_RESISTANCE = 12;
	public const EFFECT_WATER_BREATHING = 13;
	public const EFFECT_INVISIBILITY = 14;
	public const EFFECT_BLINDNESS = 15;
	public const EFFECT_NIGHT_VISION = 16;
	public const EFFECT_HUNGER = 17;
	public const EFFECT_WEAKNESS = 18;
	public const EFFECT_POISON = 19;
	public const EFFECT_WITHER = 20;
	public const EFFECT_HEALTH_BOOST = 21;
	public const EFFECT_ABSORPTION = 22;
	public const EFFECT_SATURATION = 23;
	public const EFFECT_LEVITATION = 24;

	public int $entityRuntimeId = 0;
	public int $event = 0;
	public int $effect = 0;
	public int $amplifier = 0;
	public bool $particles = false;
	public int $duration = 0;

	public static function create(int $entityRuntimeId, int $event, int $effect, int $amplifier, bool $particles, int $duration) : self{
		$result = new self();
		$result->entityRuntimeId = $entityRuntimeId;
		$result->event = $event;
		$result->effect = $effect;
		$result->amplifier = $amplifier;
		$result->particles = $particles;
		$result->duration = $duration;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->entityRuntimeId = Serializer113::readRuntimeId($in);
		$this->event = Byte::readUnsigned($in);
		$this->effect = VarInt::readSignedInt($in);
		$this->amplifier = VarInt::readSignedInt($in);
		$this->particles = Serializer113::readBool($in);
		$this->duration = VarInt::readSignedInt($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeRuntimeId($out, $this->entityRuntimeId);
		Byte::writeUnsigned($out, $this->event);
		VarInt::writeSignedInt($out, $this->effect);
		VarInt::writeSignedInt($out, $this->amplifier);
		Serializer113::writeBool($out, $this->particles);
		VarInt::writeSignedInt($out, $this->duration);
	}
}
