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

final class LevelEventPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x1A;

	public const EVENT_SOUND_CLICK = 1000;
	public const EVENT_SOUND_CLICK_FAIL = 1001;
	public const EVENT_SOUND_SHOOT = 1002;
	public const EVENT_SOUND_DOOR = 1003;
	public const EVENT_SOUND_FIZZ = 1004;
	public const EVENT_SOUND_IGNITE = 1005;
	public const EVENT_SOUND_GHAST = 1007;
	public const EVENT_SOUND_GHAST_SHOOT = 1008;
	public const EVENT_SOUND_BLAZE_SHOOT = 1009;
	public const EVENT_SOUND_DOOR_BUMP = 1010;
	public const EVENT_SOUND_DOOR_CRASH = 1012;
	public const EVENT_SOUND_ENDERMAN_TELEPORT = 1018;
	public const EVENT_SOUND_ANVIL_BREAK = 1020;
	public const EVENT_SOUND_ANVIL_USE = 1021;
	public const EVENT_SOUND_ANVIL_FALL = 1022;
	public const EVENT_SOUND_POP = 1030;
	public const EVENT_SOUND_PORTAL = 1032;
	public const EVENT_SOUND_ITEMFRAME_ADD_ITEM = 1040;
	public const EVENT_SOUND_ITEMFRAME_REMOVE = 1041;
	public const EVENT_SOUND_ITEMFRAME_PLACE = 1042;
	public const EVENT_SOUND_ITEMFRAME_REMOVE_ITEM = 1043;
	public const EVENT_SOUND_ITEMFRAME_ROTATE_ITEM = 1044;
	public const EVENT_SOUND_CAMERA = 1050;
	public const EVENT_SOUND_ORB = 1051;
	public const EVENT_PARTICLE_SHOOT = 2000;
	public const EVENT_PARTICLE_DESTROY = 2001;
	public const EVENT_PARTICLE_SPLASH = 2002;
	public const EVENT_PARTICLE_EYE_DESPAWN = 2003;
	public const EVENT_PARTICLE_SPAWN = 2004;
	public const EVENT_GUARDIAN_CURSE = 2006;
	public const EVENT_PARTICLE_BLOCK_FORCE_FIELD = 2008;
	public const EVENT_PARTICLE_PUNCH_BLOCK = 2014;
	public const EVENT_START_RAIN = 3001;
	public const EVENT_START_THUNDER = 3002;
	public const EVENT_STOP_RAIN = 3003;
	public const EVENT_STOP_THUNDER = 3004;
	public const EVENT_PAUSE_GAME = 3005;
	public const EVENT_REDSTONE_TRIGGER = 3500;
	public const EVENT_CAULDRON_EXPLODE = 3501;
	public const EVENT_CAULDRON_DYE_ARMOR = 3502;
	public const EVENT_CAULDRON_CLEAN_ARMOR = 3503;
	public const EVENT_CAULDRON_FILL_POTION = 3504;
	public const EVENT_CAULDRON_TAKE_POTION = 3505;
	public const EVENT_CAULDRON_FILL_WATER = 3506;
	public const EVENT_CAULDRON_TAKE_WATER = 3507;
	public const EVENT_CAULDRON_ADD_DYE = 3508;
	public const EVENT_BLOCK_START_BREAK = 3600;
	public const EVENT_BLOCK_STOP_BREAK = 3601;
	public const EVENT_SET_DATA = 4000;
	public const EVENT_PLAYERS_SLEEPING = 9800;
	public const EVENT_ADD_PARTICLE_MASK = 0x4000;
	public const EVENT_SOUND_ITEM_THROWN = 1031;
	public const EVENT_SOUND_BLOCK_PLACE = 1052;
	public const EVENT_PARTICLE_BONEMEAL = 2005;
	public const PARTICLE_BUBBLE = 1;
	public const PARTICLE_CRITICAL = 2;
	public const PARTICLE_BLOCK_FORCE_FIELD = 3;
	public const PARTICLE_SMOKE = 4;
	public const PARTICLE_EXPLODE = 5;
	public const PARTICLE_EVAPORATION = 6;
	public const PARTICLE_FLAME = 7;
	public const PARTICLE_LAVA = 8;
	public const PARTICLE_LARGE_SMOKE = 9;
	public const PARTICLE_REDSTONE = 10;
	public const PARTICLE_RISING_RED_DUST = 11;
	public const PARTICLE_ITEM_BREAK = 12;
	public const PARTICLE_SNOWBALL_POOF = 13;
	public const PARTICLE_HUGE_EXPLODE = 14;
	public const PARTICLE_HUGE_EXPLODE_SEED = 15;
	public const PARTICLE_MOB_FLAME = 16;
	public const PARTICLE_HEART = 17;
	public const PARTICLE_TERRAIN = 18;
	public const PARTICLE_SUSPENDED_TOWN = 19;
	public const PARTICLE_PORTAL = 20;
	public const PARTICLE_SPLASH = 21;
	public const PARTICLE_WATER_WAKE = 22;
	public const PARTICLE_DRIP_WATER = 23;
	public const PARTICLE_DRIP_LAVA = 24;
	public const PARTICLE_FALLING_DUST = 25;
	public const PARTICLE_MOB_SPELL = 26;
	public const PARTICLE_MOB_SPELL_AMBIENT = 27;
	public const PARTICLE_MOB_SPELL_INSTANTANEOUS = 28;
	public const PARTICLE_INK = 29;
	public const PARTICLE_SLIME = 30;
	public const PARTICLE_RAIN_SPLASH = 31;
	public const PARTICLE_VILLAGER_ANGRY = 32;
	public const PARTICLE_VILLAGER_HAPPY = 33;
	public const PARTICLE_ENCHANTMENT_TABLE = 34;
	public const PARTICLE_TRACKING_EMITTER = 35;
	public const PARTICLE_NOTE = 36;
	public const PARTICLE_WITCH_SPELL = 37;
	public const PARTICLE_CARROT = 38;
	public const PARTICLE_END_ROD = 40;
	public const PARTICLE_DRAGONS_BREATH = 41;

	public int $event = 0;
	public Vector3 $position;
	public int $data = 0;

	public static function create(int $event, Vector3 $position, int $data) : self{
		$result = new self();
		$result->event = $event;
		$result->position = $position;
		$result->data = $data;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->event = VarInt::readSignedInt($in);
		$this->position = Serializer113::readVector3f($in);
		$this->data = VarInt::readSignedInt($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		VarInt::writeSignedInt($out, $this->event);
		Serializer113::writeVector3f($out, $this->position);
		VarInt::writeSignedInt($out, $this->data);
	}
}
