<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\convert;

use pocketmine\utils\TextFormat;
use function mb_check_encoding;
use function mb_scrub;
use function preg_replace;
use function strtr;

final class TextSanitizer113{
	private const COLORS = [
		TextFormat::MINECOIN_GOLD => TextFormat::GOLD,
		TextFormat::MATERIAL_QUARTZ => TextFormat::WHITE,
		TextFormat::MATERIAL_IRON => TextFormat::GRAY,
		TextFormat::MATERIAL_NETHERITE => TextFormat::DARK_GRAY,
		TextFormat::MATERIAL_REDSTONE => TextFormat::DARK_RED,
		TextFormat::MATERIAL_COPPER => TextFormat::GOLD,
		TextFormat::MATERIAL_GOLD => TextFormat::GOLD,
		TextFormat::MATERIAL_EMERALD => TextFormat::DARK_GREEN,
		TextFormat::MATERIAL_DIAMOND => TextFormat::AQUA,
		TextFormat::MATERIAL_LAPIS => TextFormat::DARK_BLUE,
		TextFormat::MATERIAL_AMETHYST => TextFormat::LIGHT_PURPLE,
		TextFormat::MATERIAL_RESIN => TextFormat::GOLD,
	];

	public static function clean(string $text) : string{
		if(!mb_check_encoding($text, "UTF-8")){
			$text = mb_scrub($text, "UTF-8");
		}
		$text = preg_replace('/[\x{E000}-\x{F8FF}\x{10000}-\x{10FFFF}]/u', "", $text) ?? $text;
		return strtr($text, self::COLORS);
	}
}
