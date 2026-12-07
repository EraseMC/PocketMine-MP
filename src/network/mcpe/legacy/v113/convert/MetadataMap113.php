<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\convert;

use pocketmine\network\mcpe\legacy\v113\protocol\AddEntityPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\MetadataProperty113;
use pocketmine\network\mcpe\legacy\v113\session\EntityState;
use pocketmine\network\mcpe\protocol\types\entity\BlockPosMetadataProperty;
use pocketmine\network\mcpe\protocol\types\entity\ByteMetadataProperty;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataFlags as Flags;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataProperties as Properties;
use pocketmine\network\mcpe\protocol\types\entity\FloatMetadataProperty;
use pocketmine\network\mcpe\protocol\types\entity\IntMetadataProperty;
use pocketmine\network\mcpe\protocol\types\entity\LongMetadataProperty;
use pocketmine\network\mcpe\protocol\types\entity\MetadataProperty;
use pocketmine\network\mcpe\protocol\types\entity\ShortMetadataProperty;
use pocketmine\network\mcpe\protocol\types\entity\StringMetadataProperty;
use pocketmine\network\mcpe\protocol\types\entity\Vec3MetadataProperty;

final class MetadataMap113{
	private static ?BlockMap113 $blocks = null;
	private const PROPERTIES = [
		Properties::HEALTH => [1, IntMetadataProperty::class],
		Properties::VARIANT => [2, IntMetadataProperty::class],
		Properties::COLOR => [3, ByteMetadataProperty::class],
		Properties::NAMETAG => [4, StringMetadataProperty::class],
		Properties::OWNER_EID => [5, LongMetadataProperty::class],
		Properties::TARGET_EID => [6, LongMetadataProperty::class],
		Properties::AIR => [7, ShortMetadataProperty::class],
		Properties::POTION_COLOR => [8, IntMetadataProperty::class],
		Properties::POTION_AMBIENT => [9, ByteMetadataProperty::class],
		Properties::HURT_TIME => [11, IntMetadataProperty::class],
		Properties::HURT_DIRECTION => [12, IntMetadataProperty::class],
		Properties::PADDLE_TIME_LEFT => [13, FloatMetadataProperty::class],
		Properties::PADDLE_TIME_RIGHT => [14, FloatMetadataProperty::class],
		Properties::EXPERIENCE_VALUE => [15, IntMetadataProperty::class],
		Properties::MINECART_DISPLAY_OFFSET => [17, IntMetadataProperty::class],
		Properties::MINECART_HAS_DISPLAY => [18, ByteMetadataProperty::class],
		Properties::ENTITY_AGE => [25, ShortMetadataProperty::class],
		Properties::PLAYER_FLAGS => [27, ByteMetadataProperty::class],
		Properties::PLAYER_BED_POSITION => [29, BlockPosMetadataProperty::class],
		Properties::FIREBALL_POWER_X => [30, FloatMetadataProperty::class],
		Properties::FIREBALL_POWER_Y => [31, FloatMetadataProperty::class],
		Properties::FIREBALL_POWER_Z => [32, FloatMetadataProperty::class],
		Properties::POTION_AUX_VALUE => [37, ShortMetadataProperty::class],
		Properties::LEAD_HOLDER_EID => [38, LongMetadataProperty::class],
		Properties::SCALE => [39, FloatMetadataProperty::class],
		Properties::INTERACTIVE_TAG => [40, StringMetadataProperty::class],
		Properties::MAX_AIR => [43, ShortMetadataProperty::class],
		Properties::MARK_VARIANT => [44, IntMetadataProperty::class],
		Properties::BLOCK_TARGET => [48, BlockPosMetadataProperty::class],
		Properties::WITHER_INVULNERABLE_TICKS => [49, IntMetadataProperty::class],
		Properties::WITHER_TARGET_1 => [50, LongMetadataProperty::class],
		Properties::WITHER_TARGET_2 => [51, LongMetadataProperty::class],
		Properties::WITHER_TARGET_3 => [52, LongMetadataProperty::class],
		Properties::BOUNDING_BOX_WIDTH => [54, FloatMetadataProperty::class],
		Properties::BOUNDING_BOX_HEIGHT => [55, FloatMetadataProperty::class],
		Properties::FUSE_LENGTH => [56, IntMetadataProperty::class],
		Properties::RIDER_SEAT_POSITION => [57, Vec3MetadataProperty::class],
		Properties::RIDER_ROTATION_LOCKED => [58, ByteMetadataProperty::class],
		Properties::RIDER_MAX_ROTATION => [59, FloatMetadataProperty::class],
		Properties::RIDER_MIN_ROTATION => [60, FloatMetadataProperty::class],
		Properties::AREA_EFFECT_CLOUD_RADIUS => [61, FloatMetadataProperty::class],
		Properties::AREA_EFFECT_CLOUD_WAITING => [62, IntMetadataProperty::class],
		Properties::SHULKER_ATTACH_FACE => [65, ByteMetadataProperty::class],
		Properties::SHULKER_ATTACH_POS => [67, BlockPosMetadataProperty::class],
		Properties::TRADING_PLAYER_EID => [68, LongMetadataProperty::class],
		Properties::COMMAND_BLOCK_COMMAND => [71, StringMetadataProperty::class],
		Properties::COMMAND_BLOCK_LAST_OUTPUT => [72, StringMetadataProperty::class],
		Properties::COMMAND_BLOCK_TRACK_OUTPUT => [73, ByteMetadataProperty::class],
		Properties::CONTROLLING_RIDER_SEAT_NUMBER => [74, ByteMetadataProperty::class],
		Properties::STRENGTH => [75, IntMetadataProperty::class],
		Properties::MAX_STRENGTH => [76, IntMetadataProperty::class],
	];

	private const ALWAYS_SHOW_NAMETAG = 1 << 15;
	private const SHIFTED_FLAGS = [
		Flags::RESTING => 22,
		Flags::SITTING => 23,
		Flags::ANGRY => 24,
		Flags::INTERESTED => 25,
		Flags::CHARGED => 26,
		Flags::TAMED => 27,
		Flags::LEASHED => 28,
		Flags::SHEARED => 29,
		Flags::GLIDING => 30,
		Flags::ELDER => 31,
		Flags::MOVING => 32,
		Flags::BREATHING => 33,
		Flags::CHESTED => 34,
		Flags::STACKABLE => 35,
		Flags::SHOWBASE => 36,
		Flags::REARING => 37,
		Flags::VIBRATING => 38,
		Flags::IDLING => 39,
		Flags::EVOKER_SPELL => 40,
		Flags::CHARGE_ATTACK => 41,
		Flags::LINGER => 45,
	];

	/**
	 * @param array<int, MetadataProperty> $metadata
	 * @return array<int, MetadataProperty113>
	 */
	public static function convert(array $metadata, int $runtimeId, EntityState $state) : array{
		$result = [];
		$flags = $metadata[Properties::FLAGS] ?? null;
		$alwaysShowNametag = $metadata[Properties::ALWAYS_SHOW_NAMETAG] ?? null;
		if($flags instanceof LongMetadataProperty || $alwaysShowNametag instanceof ByteMetadataProperty){
			[$currentFlags, $showAlways] = $state->mergeMetadataFlags(
				$runtimeId,
				$flags instanceof LongMetadataProperty ? $flags->getValue() : null,
				$alwaysShowNametag instanceof ByteMetadataProperty ? $alwaysShowNametag->getValue() : null
			);
			$legacyFlags = $currentFlags & ((1 << (Flags::CAN_FLY + 1)) - 1);
			foreach(self::SHIFTED_FLAGS as $current => $legacy){
				if(($currentFlags & (1 << $current)) !== 0){
					$legacyFlags |= 1 << $legacy;
				}
			}
			if($showAlways !== null){
				$legacyFlags = ($legacyFlags & ~self::ALWAYS_SHOW_NAMETAG) | ($showAlways ? self::ALWAYS_SHOW_NAMETAG : 0);
			}
			$result[0] = new MetadataProperty113(MetadataProperty113::LONG, $legacyFlags);
		}

		foreach($metadata as $key => $property){
			if(!isset(self::PROPERTIES[$key])){
				continue;
			}
			[$legacyKey, $propertyClass] = self::PROPERTIES[$key];
			if($property instanceof $propertyClass){
				$value = match(true){
					$property instanceof ByteMetadataProperty => $property->getValue() & 0xff,
					$property instanceof StringMetadataProperty => TextSanitizer113::clean($property->getValue()),
					$key === Properties::VARIANT && $property instanceof IntMetadataProperty &&
						$state->getActorType($runtimeId) === AddEntityPacket113::TYPE_FALLING_SAND =>
							(self::$blocks ??= new BlockMap113())->toLegacyBlockData($property->getValue()),
					default => $property->getValue()
				};
				// For these scalar/vector properties, the modern and 113 type IDs are identical.
				$result[$legacyKey] = new MetadataProperty113($property->getTypeId(), $value);
			}
		}

		return $result;
	}
}
