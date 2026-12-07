<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\convert;

use pocketmine\network\mcpe\legacy\v113\protocol\AddEntityPacket113 as Legacy;
use pocketmine\network\mcpe\protocol\types\entity\EntityIds as Modern;

final class EntityMap113{
	private const TYPES = [
		Modern::CHICKEN => Legacy::TYPE_CHICKEN,
		Modern::COW => Legacy::TYPE_COW,
		Modern::PIG => Legacy::TYPE_PIG,
		Modern::SHEEP => Legacy::TYPE_SHEEP,
		Modern::WOLF => Legacy::TYPE_WOLF,
		Modern::VILLAGER => Legacy::TYPE_VILLAGER,
		Modern::VILLAGER_V2 => Legacy::TYPE_VILLAGER,
		Modern::MOOSHROOM => Legacy::TYPE_MOOSHROOM,
		Modern::SQUID => Legacy::TYPE_SQUID,
		Modern::RABBIT => Legacy::TYPE_RABBIT,
		Modern::BAT => Legacy::TYPE_ID_BAT,
		Modern::IRON_GOLEM => Legacy::TYPE_IRON_GOLEM,
		Modern::SNOW_GOLEM => Legacy::TYPE_SNOW_GOLEM,
		Modern::OCELOT => Legacy::TYPE_OCELOT,
		Modern::HORSE => Legacy::TYPE_ID_HORSE,
		Modern::DONKEY => Legacy::TYPE_ID_DONKEY,
		Modern::MULE => Legacy::TYPE_ID_MULE,
		Modern::SKELETON_HORSE => Legacy::TYPE_ID_SKELETON_HORSE,
		Modern::ZOMBIE_HORSE => Legacy::TYPE_ID_ZOMBIE_HORSE,
		Modern::POLAR_BEAR => Legacy::TYPE_ID_POLAR_BEAR,
		Modern::LLAMA => Legacy::TYPE_ID_LLAMA,
		Modern::ZOMBIE => Legacy::TYPE_ZOMBIE,
		Modern::CREEPER => Legacy::TYPE_CREEPER,
		Modern::SKELETON => Legacy::TYPE_SKELETON,
		Modern::SPIDER => Legacy::TYPE_SPIDER,
		Modern::ZOMBIE_PIGMAN => Legacy::TYPE_PIG_ZOMBIE,
		Modern::SLIME => Legacy::TYPE_ID_SLIME,
		Modern::ENDERMAN => Legacy::TYPE_ENDERMAN,
		Modern::SILVERFISH => Legacy::TYPE_SILVERFISH,
		Modern::CAVE_SPIDER => Legacy::TYPE_CAVE_SPIDER,
		Modern::GHAST => Legacy::TYPE_GHAST,
		Modern::MAGMA_CUBE => Legacy::TYPE_ID_MAGMA_CUBE,
		Modern::BLAZE => Legacy::TYPE_BLAZE,
		Modern::ZOMBIE_VILLAGER => Legacy::TYPE_ZOMBIE_VILLAGER,
		Modern::ZOMBIE_VILLAGER_V2 => Legacy::TYPE_ZOMBIE_VILLAGER,
		Modern::WITCH => Legacy::TYPE_ID_WITCH,
		Modern::STRAY => Legacy::TYPE_ID_STRAY,
		Modern::HUSK => Legacy::TYPE_ID_HUSK,
		Modern::WITHER_SKELETON => Legacy::TYPE_ID_WITHER_SKELETON,
		Modern::GUARDIAN => Legacy::TYPE_ID_GUARDIAN,
		Modern::ELDER_GUARDIAN => Legacy::TYPE_ID_ELDER_GUARDIAN,
		Modern::WITHER => Legacy::TYPE_ID_WITHER,
		Modern::ENDER_DRAGON => Legacy::TYPE_ID_ENDER_DRAGON,
		Modern::SHULKER => Legacy::TYPE_ID_SHULKER,
		Modern::ENDERMITE => Legacy::TYPE_ID_ENDERMITE,
		Modern::VINDICATOR => Legacy::TYPE_ID_VINDICATOR,
		Modern::TNT => Legacy::TYPE_PRIMED_TNT,
		Modern::FALLING_BLOCK => Legacy::TYPE_FALLING_SAND,
		Modern::XP_BOTTLE => Legacy::TYPE_ID_EXP_BOTTLE,
		Modern::XP_ORB => Legacy::TYPE_ID_EXP_ORB,
		Modern::EYE_OF_ENDER_SIGNAL => Legacy::TYPE_ID_EYE_OF_ENDER_SIGNAL,
		Modern::ENDER_CRYSTAL => Legacy::TYPE_ID_ENDER_CRYSTAL,
		Modern::SHULKER_BULLET => Legacy::TYPE_ID_SHULKER_BULLET,
		Modern::FISHING_HOOK => Legacy::TYPE_FISHING_HOOK,
		Modern::DRAGON_FIREBALL => Legacy::TYPE_ID_DRAGON_FIREBALL,
		Modern::ARROW => Legacy::TYPE_ARROW,
		Modern::SNOWBALL => Legacy::TYPE_SNOWBALL,
		Modern::EGG => Legacy::TYPE_EGG,
		Modern::PAINTING => Legacy::TYPE_ID_PAINTING,
		Modern::MINECART => Legacy::TYPE_ID_MINECART,
		Modern::FIREBALL => Legacy::TYPE_FIRE_BALL,
		Modern::SPLASH_POTION => Legacy::TYPE_ID_SPLASH_POTION,
		Modern::ENDER_PEARL => Legacy::TYPE_ID_ENDER_PERL,
		Modern::LEASH_KNOT => Legacy::TYPE_ID_LEASH_KNOT,
		Modern::WITHER_SKULL => Legacy::TYPE_ID_WITHER_SKULL,
		Modern::BOAT => Legacy::TYPE_ID_BOAT,
		Modern::WITHER_SKULL_DANGEROUS => Legacy::TYPE_ID_WITHER_SKULL_DANGEROUS,
		Modern::LIGHTNING_BOLT => Legacy::TYPE_ID_LIGHTNING_BOLT,
		Modern::SMALL_FIREBALL => Legacy::TYPE_ID_SMALL_FIREBALL,
		Modern::AREA_EFFECT_CLOUD => Legacy::TYPE_ID_AREA_EFFECT_CLOUD,
		Modern::HOPPER_MINECART => Legacy::TYPE_ID_MINECART_HOPPER,
		Modern::TNT_MINECART => Legacy::TYPE_ID_MINECART_TNT,
		Modern::CHEST_MINECART => Legacy::TYPE_ID_MINECART_CHEST,
		Modern::COMMAND_BLOCK_MINECART => Legacy::TYPE_ID_MINECART_COMMAND_BLOCK,
		Modern::LINGERING_POTION => Legacy::TYPE_ID_LINGERING_POTION,
		Modern::LLAMA_SPIT => Legacy::TYPE_ID_LLAMA_SPLIT,
		Modern::EVOCATION_FANG => Legacy::TYPE_ID_EVOCATION_FANGS,
		Modern::EVOCATION_ILLAGER => Legacy::TYPE_ID_EVOKER,
		Modern::VEX => Legacy::TYPE_ID_VEX,

		Modern::CAT => Legacy::TYPE_OCELOT,
		Modern::DROWNED => Legacy::TYPE_ZOMBIE,
		Modern::GLOW_SQUID => Legacy::TYPE_SQUID,
		Modern::PIGLIN => Legacy::TYPE_PIG_ZOMBIE,
		Modern::PIGLIN_BRUTE => Legacy::TYPE_PIG_ZOMBIE,
		Modern::TRADER_LLAMA => Legacy::TYPE_ID_LLAMA,
		Modern::WANDERING_TRADER => Legacy::TYPE_VILLAGER,
		Modern::CHEST_BOAT => Legacy::TYPE_ID_BOAT,
		Modern::THROWN_TRIDENT => Legacy::TYPE_ARROW,
	];

	public static function toLegacy(string $type) : ?int{
		return self::TYPES[$type] ?? null;
	}
}
