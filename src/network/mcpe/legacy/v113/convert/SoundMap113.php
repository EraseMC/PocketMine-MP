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


use pocketmine\network\mcpe\legacy\v113\protocol\LevelSoundEventPacket113 as LegacySound;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\types\LevelSoundEvent;
use function in_array;

final class SoundMap113{
	private const SOUNDS = [
		LevelSoundEvent::ITEM_USE_ON => LegacySound::SOUND_ITEM_USE_ON,
		LevelSoundEvent::HIT => LegacySound::SOUND_HIT,
		LevelSoundEvent::STEP => LegacySound::SOUND_STEP,
		LevelSoundEvent::JUMP => LegacySound::SOUND_JUMP,
		LevelSoundEvent::BREAK => LegacySound::SOUND_BREAK,
		LevelSoundEvent::PLACE => LegacySound::SOUND_PLACE,
		LevelSoundEvent::HEAVY_STEP => LegacySound::SOUND_HEAVY_STEP,
		LevelSoundEvent::GALLOP => LegacySound::SOUND_GALLOP,
		LevelSoundEvent::FALL => LegacySound::SOUND_FALL,
		LevelSoundEvent::AMBIENT => LegacySound::SOUND_AMBIENT,
		LevelSoundEvent::AMBIENT_BABY => LegacySound::SOUND_AMBIENT_BABY,
		LevelSoundEvent::AMBIENT_IN_WATER => LegacySound::SOUND_AMBIENT_IN_WATER,
		LevelSoundEvent::BREATHE => LegacySound::SOUND_BREATHE,
		LevelSoundEvent::DEATH => LegacySound::SOUND_DEATH,
		LevelSoundEvent::DEATH_IN_WATER => LegacySound::SOUND_DEATH_IN_WATER,
		LevelSoundEvent::DEATH_TO_ZOMBIE => LegacySound::SOUND_DEATH_TO_ZOMBIE,
		LevelSoundEvent::HURT => LegacySound::SOUND_HURT,
		LevelSoundEvent::HURT_IN_WATER => LegacySound::SOUND_HURT_IN_WATER,
		LevelSoundEvent::MAD => LegacySound::SOUND_MAD,
		LevelSoundEvent::BOOST => LegacySound::SOUND_BOOST,
		LevelSoundEvent::BOW => LegacySound::SOUND_BOW,
		LevelSoundEvent::SQUISH_BIG => LegacySound::SOUND_SQUISH_BIG,
		LevelSoundEvent::SQUISH_SMALL => LegacySound::SOUND_SQUISH_SMALL,
		LevelSoundEvent::FALL_BIG => LegacySound::SOUND_FALL_BIG,
		LevelSoundEvent::FALL_SMALL => LegacySound::SOUND_FALL_SMALL,
		LevelSoundEvent::SPLASH => LegacySound::SOUND_SPLASH,
		LevelSoundEvent::FIZZ => LegacySound::SOUND_FIZZ,
		LevelSoundEvent::FLAP => LegacySound::SOUND_FLAP,
		LevelSoundEvent::SWIM => LegacySound::SOUND_SWIM,
		LevelSoundEvent::DRINK => LegacySound::SOUND_DRINK,
		LevelSoundEvent::EAT => LegacySound::SOUND_EAT,
		LevelSoundEvent::TAKEOFF => LegacySound::SOUND_TAKEOFF,
		LevelSoundEvent::SHAKE => LegacySound::SOUND_SHAKE,
		LevelSoundEvent::PLOP => LegacySound::SOUND_PLOP,
		LevelSoundEvent::LAND => LegacySound::SOUND_LAND,
		LevelSoundEvent::SADDLE => LegacySound::SOUND_SADDLE,
		LevelSoundEvent::ARMOR => LegacySound::SOUND_ARMOR,
		LevelSoundEvent::ADD_CHEST => LegacySound::SOUND_ADD_CHEST,
		LevelSoundEvent::THROW => LegacySound::SOUND_THROW,
		LevelSoundEvent::ATTACK => LegacySound::SOUND_ATTACK,
		LevelSoundEvent::ATTACK_NODAMAGE => LegacySound::SOUND_ATTACK_NODAMAGE,
		LevelSoundEvent::WARN => LegacySound::SOUND_WARN,
		LevelSoundEvent::SHEAR => LegacySound::SOUND_SHEAR,
		LevelSoundEvent::MILK => LegacySound::SOUND_MILK,
		LevelSoundEvent::THUNDER => LegacySound::SOUND_THUNDER,
		LevelSoundEvent::EXPLODE => LegacySound::SOUND_EXPLODE,
		LevelSoundEvent::FIRE => LegacySound::SOUND_FIRE,
		LevelSoundEvent::IGNITE => LegacySound::SOUND_IGNITE,
		LevelSoundEvent::FUSE => LegacySound::SOUND_FUSE,
		LevelSoundEvent::STARE => LegacySound::SOUND_STARE,
		LevelSoundEvent::SPAWN => LegacySound::SOUND_SPAWN,
		LevelSoundEvent::SHOOT => LegacySound::SOUND_SHOOT,
		LevelSoundEvent::BREAK_BLOCK => LegacySound::SOUND_BREAK_BLOCK,
		LevelSoundEvent::REMEDY => LegacySound::SOUND_REMEDY,
		LevelSoundEvent::UNFECT => LegacySound::SOUND_UNFECT,
		LevelSoundEvent::LEVELUP => LegacySound::SOUND_LEVELUP,
		LevelSoundEvent::BOW_HIT => LegacySound::SOUND_BOW_HIT,
		LevelSoundEvent::BULLET_HIT => LegacySound::SOUND_BULLET_HIT,
		LevelSoundEvent::EXTINGUISH_FIRE => LegacySound::SOUND_EXTINGUISH_FIRE,
		LevelSoundEvent::ITEM_FIZZ => LegacySound::SOUND_ITEM_FIZZ,
		LevelSoundEvent::CHEST_OPEN => LegacySound::SOUND_CHEST_OPEN,
		LevelSoundEvent::CHEST_CLOSED => LegacySound::SOUND_CHEST_CLOSED,
		LevelSoundEvent::SHULKERBOX_OPEN => LegacySound::SOUND_SHULKERBOX_OPEN,
		LevelSoundEvent::SHULKERBOX_CLOSED => LegacySound::SOUND_SHULKERBOX_CLOSED,
		LevelSoundEvent::POWER_ON => LegacySound::SOUND_POWER_ON,
		LevelSoundEvent::POWER_OFF => LegacySound::SOUND_POWER_OFF,
		LevelSoundEvent::ATTACH => LegacySound::SOUND_ATTACH,
		LevelSoundEvent::DETACH => LegacySound::SOUND_DETACH,
		LevelSoundEvent::DENY => LegacySound::SOUND_DENY,
		LevelSoundEvent::TRIPOD => LegacySound::SOUND_TRIPOD,
		LevelSoundEvent::POP => LegacySound::SOUND_POP,
		LevelSoundEvent::DROP_SLOT => LegacySound::SOUND_DROP_SLOT,
		LevelSoundEvent::NOTE => LegacySound::SOUND_NOTE,
		LevelSoundEvent::THORNS => LegacySound::SOUND_THORNS,
		LevelSoundEvent::PISTON_IN => LegacySound::SOUND_PISTON_IN,
		LevelSoundEvent::PISTON_OUT => LegacySound::SOUND_PISTON_OUT,
		LevelSoundEvent::PORTAL => LegacySound::SOUND_PORTAL,
		LevelSoundEvent::WATER => LegacySound::SOUND_WATER,
		LevelSoundEvent::LAVA_POP => LegacySound::SOUND_LAVA_POP,
		LevelSoundEvent::LAVA => LegacySound::SOUND_LAVA,
		LevelSoundEvent::BURP => LegacySound::SOUND_BURP,
		LevelSoundEvent::BUCKET_FILL_WATER => LegacySound::SOUND_BUCKET_FILL_WATER,
		LevelSoundEvent::BUCKET_FILL_LAVA => LegacySound::SOUND_BUCKET_FILL_LAVA,
		LevelSoundEvent::BUCKET_EMPTY_WATER => LegacySound::SOUND_BUCKET_EMPTY_WATER,
		LevelSoundEvent::BUCKET_EMPTY_LAVA => LegacySound::SOUND_BUCKET_EMPTY_LAVA,
		LevelSoundEvent::ELDERGUARDIAN_CURSE => LegacySound::SOUND_ELDERGUARDIAN_CURSE,
		LevelSoundEvent::MOB_WARNING => LegacySound::SOUND_MOB_WARNING,
		LevelSoundEvent::MOB_WARNING_BABY => LegacySound::SOUND_MOB_WARNING_BABY,
		LevelSoundEvent::TELEPORT => LegacySound::SOUND_TELEPORT,
		LevelSoundEvent::SHULKER_OPEN => LegacySound::SOUND_SHULKER_OPEN,
		LevelSoundEvent::SHULKER_CLOSE => LegacySound::SOUND_SHULKER_CLOSE,
		LevelSoundEvent::HAGGLE => LegacySound::SOUND_HAGGLE,
		LevelSoundEvent::HAGGLE_YES => LegacySound::SOUND_HAGGLE_YES,
		LevelSoundEvent::HAGGLE_NO => LegacySound::SOUND_HAGGLE_NO,
		LevelSoundEvent::HAGGLE_IDLE => LegacySound::SOUND_HAGGLE_IDLE,
		LevelSoundEvent::CHORUSGROW => LegacySound::SOUND_CHORUSGROW,
		LevelSoundEvent::CHORUSDEATH => LegacySound::SOUND_CHORUSDEATH,
		LevelSoundEvent::GLASS => LegacySound::SOUND_GLASS,
		LevelSoundEvent::CAST_SPELL => LegacySound::SOUND_CAST_SPELL,
		LevelSoundEvent::PREPARE_ATTACK => LegacySound::SOUND_PREPARE_ATTACK,
		LevelSoundEvent::PREPARE_SUMMON => LegacySound::SOUND_PREPARE_SUMMON,
		LevelSoundEvent::PREPARE_WOLOLO => LegacySound::SOUND_PREPARE_WOLOLO,
		LevelSoundEvent::FANG => LegacySound::SOUND_FANG,
		LevelSoundEvent::CHARGE => LegacySound::SOUND_CHARGE,
		LevelSoundEvent::CAMERA_TAKE_PICTURE => LegacySound::SOUND_CAMERA_TAKE_PICTURE,
		LevelSoundEvent::DEFAULT => LegacySound::SOUND_DEFAULT,
		LevelSoundEvent::FLOP => LegacySound::SOUND_GUARDIAN_FLOP,
	];

	private const BLOCK_SOUNDS = [
		LegacySound::SOUND_ITEM_USE_ON, LegacySound::SOUND_HIT, LegacySound::SOUND_STEP,
		LegacySound::SOUND_JUMP, LegacySound::SOUND_BREAK, LegacySound::SOUND_PLACE,
		LegacySound::SOUND_HEAVY_STEP, LegacySound::SOUND_FALL, LegacySound::SOUND_LAND, LegacySound::SOUND_BREAK_BLOCK,
	];

	private const ACTORS = [
		"minecraft:chicken" => 10,
		"minecraft:cow" => 11,
		"minecraft:pig" => 12,
		"minecraft:sheep" => 13,
		"minecraft:wolf" => 14,
		"minecraft:villager" => 15,
		"minecraft:mooshroom" => 16,
		"minecraft:squid" => 17,
		"minecraft:rabbit" => 18,
		"minecraft:bat" => 19,
		"minecraft:iron_golem" => 20,
		"minecraft:snow_golem" => 21,
		"minecraft:ocelot" => 22,
		"minecraft:horse" => 23,
		"minecraft:donkey" => 24,
		"minecraft:mule" => 25,
		"minecraft:skeleton_horse" => 26,
		"minecraft:zombie_horse" => 27,
		"minecraft:polar_bear" => 28,
		"minecraft:llama" => 29,
		"minecraft:zombie" => 32,
		"minecraft:creeper" => 33,
		"minecraft:skeleton" => 34,
		"minecraft:spider" => 35,
		"minecraft:zombie_pigman" => 36,
		"minecraft:slime" => 37,
		"minecraft:enderman" => 38,
		"minecraft:silverfish" => 39,
		"minecraft:cave_spider" => 40,
		"minecraft:ghast" => 41,
		"minecraft:magma_cube" => 42,
		"minecraft:blaze" => 43,
		"minecraft:zombie_villager" => 44,
		"minecraft:witch" => 45,
		"minecraft:stray" => 46,
		"minecraft:husk" => 47,
		"minecraft:wither_skeleton" => 48,
		"minecraft:guardian" => 49,
		"minecraft:elder_guardian" => 50,
		"minecraft:wither" => 52,
		"minecraft:ender_dragon" => 53,
		"minecraft:shulker" => 54,
		"minecraft:endermite" => 55,
		"minecraft:vindicator" => 57,
		"minecraft:player" => 63,
	];

	private static ?BlockMap113 $blocks = null;

	public static function translate(LevelSoundEventPacket $packet) : ?LegacySound{
		$id = self::SOUNDS[$packet->sound] ?? null;
		if($id === null){
			return null;
		}
		$data = $packet->extraData;
		if($data >= 0 && in_array($id, self::BLOCK_SOUNDS, true)){
			$data = (self::$blocks ??= new BlockMap113())->toLegacy($data) >> 4;
		}
		// The codec's pitch field carries the numeric actor type in 113.
		$actor = self::ACTORS[$packet->entityType] ?? 1;
		return LegacySound::create($id, $packet->position, $data, $actor, $packet->isBabyMob, $packet->disableRelativeVolume);
	}
}
