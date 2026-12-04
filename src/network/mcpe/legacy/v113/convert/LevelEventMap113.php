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

namespace pocketmine\network\mcpe\legacy\v113\convert;


use pocketmine\math\Vector3;
use pocketmine\network\mcpe\legacy\v113\protocol\LevelEventPacket113 as LegacyEvent;
use pocketmine\network\mcpe\protocol\LevelEventPacket;
use pocketmine\network\mcpe\protocol\types\LevelEvent;
use pocketmine\network\mcpe\protocol\types\ParticleIds;

final class LevelEventMap113{
	private const EVENTS = [
		LevelEvent::SOUND_CLICK => LegacyEvent::EVENT_SOUND_CLICK,
		LevelEvent::SOUND_CLICK_FAIL => LegacyEvent::EVENT_SOUND_CLICK_FAIL,
		LevelEvent::SOUND_SHOOT => LegacyEvent::EVENT_SOUND_SHOOT,
		LevelEvent::SOUND_DOOR => LegacyEvent::EVENT_SOUND_DOOR,
		LevelEvent::SOUND_FIZZ => LegacyEvent::EVENT_SOUND_FIZZ,
		LevelEvent::SOUND_IGNITE => LegacyEvent::EVENT_SOUND_IGNITE,
		LevelEvent::SOUND_GHAST => LegacyEvent::EVENT_SOUND_GHAST,
		LevelEvent::SOUND_GHAST_SHOOT => LegacyEvent::EVENT_SOUND_GHAST_SHOOT,
		LevelEvent::SOUND_BLAZE_SHOOT => LegacyEvent::EVENT_SOUND_BLAZE_SHOOT,
		LevelEvent::SOUND_DOOR_BUMP => LegacyEvent::EVENT_SOUND_DOOR_BUMP,
		LevelEvent::SOUND_DOOR_CRASH => LegacyEvent::EVENT_SOUND_DOOR_CRASH,
		LevelEvent::SOUND_ENDERMAN_TELEPORT => LegacyEvent::EVENT_SOUND_ENDERMAN_TELEPORT,
		LevelEvent::SOUND_ANVIL_BREAK => LegacyEvent::EVENT_SOUND_ANVIL_BREAK,
		LevelEvent::SOUND_ANVIL_USE => LegacyEvent::EVENT_SOUND_ANVIL_USE,
		LevelEvent::SOUND_ANVIL_FALL => LegacyEvent::EVENT_SOUND_ANVIL_FALL,
		LevelEvent::SOUND_POP => LegacyEvent::EVENT_SOUND_POP,
		LevelEvent::SOUND_PORTAL => LegacyEvent::EVENT_SOUND_PORTAL,
		LevelEvent::SOUND_ITEMFRAME_ADD_ITEM => LegacyEvent::EVENT_SOUND_ITEMFRAME_ADD_ITEM,
		LevelEvent::SOUND_ITEMFRAME_REMOVE => LegacyEvent::EVENT_SOUND_ITEMFRAME_REMOVE,
		LevelEvent::SOUND_ITEMFRAME_PLACE => LegacyEvent::EVENT_SOUND_ITEMFRAME_PLACE,
		LevelEvent::SOUND_ITEMFRAME_REMOVE_ITEM => LegacyEvent::EVENT_SOUND_ITEMFRAME_REMOVE_ITEM,
		LevelEvent::SOUND_ITEMFRAME_ROTATE_ITEM => LegacyEvent::EVENT_SOUND_ITEMFRAME_ROTATE_ITEM,
		LevelEvent::SOUND_CAMERA => LegacyEvent::EVENT_SOUND_CAMERA,
		LevelEvent::SOUND_ORB => LegacyEvent::EVENT_SOUND_ORB,
		LevelEvent::PARTICLE_SHOOT => LegacyEvent::EVENT_PARTICLE_SHOOT,
		LevelEvent::PARTICLE_DESTROY => LegacyEvent::EVENT_PARTICLE_DESTROY,
		LevelEvent::PARTICLE_SPLASH => LegacyEvent::EVENT_PARTICLE_SPLASH,
		LevelEvent::PARTICLE_EYE_DESPAWN => LegacyEvent::EVENT_PARTICLE_EYE_DESPAWN,
		LevelEvent::PARTICLE_SPAWN => LegacyEvent::EVENT_PARTICLE_SPAWN,
		LevelEvent::GUARDIAN_CURSE => LegacyEvent::EVENT_GUARDIAN_CURSE,
		LevelEvent::PARTICLE_BLOCK_FORCE_FIELD => LegacyEvent::EVENT_PARTICLE_BLOCK_FORCE_FIELD,
		LevelEvent::PARTICLE_PUNCH_BLOCK => LegacyEvent::EVENT_PARTICLE_PUNCH_BLOCK,
		LevelEvent::START_RAIN => LegacyEvent::EVENT_START_RAIN,
		LevelEvent::START_THUNDER => LegacyEvent::EVENT_START_THUNDER,
		LevelEvent::STOP_RAIN => LegacyEvent::EVENT_STOP_RAIN,
		LevelEvent::STOP_THUNDER => LegacyEvent::EVENT_STOP_THUNDER,
		LevelEvent::REDSTONE_TRIGGER => LegacyEvent::EVENT_REDSTONE_TRIGGER,
		LevelEvent::CAULDRON_EXPLODE => LegacyEvent::EVENT_CAULDRON_EXPLODE,
		LevelEvent::CAULDRON_DYE_ARMOR => LegacyEvent::EVENT_CAULDRON_DYE_ARMOR,
		LevelEvent::CAULDRON_CLEAN_ARMOR => LegacyEvent::EVENT_CAULDRON_CLEAN_ARMOR,
		LevelEvent::CAULDRON_FILL_POTION => LegacyEvent::EVENT_CAULDRON_FILL_POTION,
		LevelEvent::CAULDRON_TAKE_POTION => LegacyEvent::EVENT_CAULDRON_TAKE_POTION,
		LevelEvent::CAULDRON_FILL_WATER => LegacyEvent::EVENT_CAULDRON_FILL_WATER,
		LevelEvent::CAULDRON_TAKE_WATER => LegacyEvent::EVENT_CAULDRON_TAKE_WATER,
		LevelEvent::CAULDRON_ADD_DYE => LegacyEvent::EVENT_CAULDRON_ADD_DYE,
		LevelEvent::BLOCK_START_BREAK => LegacyEvent::EVENT_BLOCK_START_BREAK,
		LevelEvent::BLOCK_STOP_BREAK => LegacyEvent::EVENT_BLOCK_STOP_BREAK,
		LevelEvent::SET_DATA => LegacyEvent::EVENT_SET_DATA,
		LevelEvent::PLAYERS_SLEEPING => LegacyEvent::EVENT_PLAYERS_SLEEPING,
	];

	private const PARTICLES = [
		ParticleIds::BUBBLE => 1,
		ParticleIds::CRITICAL => 2,
		ParticleIds::BLOCK_FORCE_FIELD => 3,
		ParticleIds::SMOKE => 4,
		ParticleIds::EXPLODE => 5,
		ParticleIds::EVAPORATION => 6,
		ParticleIds::FLAME => 7,
		ParticleIds::LAVA => 8,
		ParticleIds::LARGE_SMOKE => 9,
		ParticleIds::REDSTONE => 10,
		ParticleIds::RISING_RED_DUST => 11,
		ParticleIds::ITEM_BREAK => 12,
		ParticleIds::SNOWBALL_POOF => 13,
		ParticleIds::HUGE_EXPLODE => 14,
		ParticleIds::HUGE_EXPLODE_SEED => 15,
		ParticleIds::MOB_FLAME => 16,
		ParticleIds::HEART => 17,
		ParticleIds::TERRAIN => 18,
		ParticleIds::TOWN_AURA => 19,
		ParticleIds::PORTAL => 20,
		ParticleIds::WATER_SPLASH => 21,
		ParticleIds::WATER_WAKE => 22,
		ParticleIds::DRIP_WATER => 23,
		ParticleIds::DRIP_LAVA => 24,
		ParticleIds::DUST => 25,
		ParticleIds::MOB_SPELL => 26,
		ParticleIds::MOB_SPELL_AMBIENT => 27,
		ParticleIds::MOB_SPELL_INSTANTANEOUS => 28,
		ParticleIds::INK => 29,
		ParticleIds::SLIME => 30,
		ParticleIds::RAIN_SPLASH => 31,
		ParticleIds::VILLAGER_ANGRY => 32,
		ParticleIds::VILLAGER_HAPPY => 33,
		ParticleIds::ENCHANTMENT_TABLE => 34,
		ParticleIds::TRACKING_EMITTER => 35,
		ParticleIds::NOTE => 36,
		ParticleIds::WITCH_SPELL => 37,
		ParticleIds::CARROT => 38,
		ParticleIds::END_ROD => 40,
		ParticleIds::DRAGONS_BREATH => 41,
	];

	private static ?BlockMap113 $blocks = null;

	public static function translate(LevelEventPacket $packet) : ?LegacyEvent{
		$id = $packet->eventId;
		$data = $packet->eventData;
		$position = $packet->position ?? Vector3::zero();

		if(($id & LevelEvent::ADD_PARTICLE_MASK) !== 0){
			$particle = $id & ~LevelEvent::ADD_PARTICLE_MASK;
			$legacyParticle = self::PARTICLES[$particle] ?? null;
			if($legacyParticle === null){
				return null;
			}
			if($particle === ParticleIds::TERRAIN){
				$data = self::legacyBlockData($data);
			}elseif($particle === ParticleIds::ITEM_BREAK){
				[$item, $meta] = ItemMap113::toLegacyId($data >> 16, $data & 0xffff);
				$data = ($item << 16) | $meta;
			}
			return LegacyEvent::create(LegacyEvent::EVENT_ADD_PARTICLE_MASK | $legacyParticle, $position, $data);
		}

		$legacy = self::EVENTS[$id] ?? null;
		if($id === LevelEvent::PARTICLE_DESTROY){
			$data = self::legacyBlockData($data);
		}elseif($id === LevelEvent::PARTICLE_PUNCH_BLOCK){
			$data = self::legacyBlockData($data & 0xffffff) | (($data >> 24) << 16);
		}elseif($id >= LevelEvent::PARTICLE_PUNCH_BLOCK_DOWN && $id <= LevelEvent::PARTICLE_PUNCH_BLOCK_EAST){
			$legacy = LegacyEvent::EVENT_PARTICLE_PUNCH_BLOCK;
			$data = self::legacyBlockData($data) | (($id - LevelEvent::PARTICLE_PUNCH_BLOCK_DOWN) << 16);
		}
		return $legacy !== null ? LegacyEvent::create($legacy, $position, $data) : null;
	}

	private static function legacyBlockData(int $runtimeId) : int{
		$legacy = (self::$blocks ??= new BlockMap113())->toLegacy($runtimeId);
		return ($legacy >> 4) | (($legacy & 15) << 8);
	}
}
