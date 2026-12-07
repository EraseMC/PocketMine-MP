<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\convert;

use pocketmine\network\mcpe\legacy\v113\protocol\types\Skin113;
use pocketmine\network\mcpe\protocol\types\skin\SkinData;
use pocketmine\utils\Filesystem;
use function dirname;
use function intdiv;
use function strlen;
use function substr;

final class SkinConverter113{
	private const SIDE = 64;
	private const RGBA_BYTES = 4;
	private static ?Skin113 $defaultSkin = null;

	public static function defaultSkin() : Skin113{
		return self::$defaultSkin ??= new Skin113(
			"Standard_Custom",
			Filesystem::fileGetContents(dirname(__DIR__, 6) . "/resources/legacy113/steve.rgba")
		);
	}

	public static function convert(SkinData $skin) : Skin113{
		$image = $skin->getSkinImage();
		return self::convertImage($skin->getSkinId(), $image->getWidth(), $image->getHeight(), $image->getData(), $skin->isPersona());
	}

	public static function convertImage(string $skinId, int $width, int $height, string $rgba, bool $persona = false) : Skin113{
		if($persona || $width <= 0 || $height <= 0 || strlen($rgba) !== $width * $height * self::RGBA_BYTES){
			return self::defaultSkin();
		}
		if($width === self::SIDE && ($height === 32 || $height === self::SIDE)){
			return new Skin113($skinId, $rgba);
		}
		if($width !== $height || $width < 128){
			return self::defaultSkin();
		}

		$pixels = "";
		for($y = 0; $y < self::SIDE; ++$y){
			$row = intdiv($y * $height, self::SIDE) * $width;
			for($x = 0; $x < self::SIDE; ++$x){
				$offset = ($row + intdiv($x * $width, self::SIDE)) * self::RGBA_BYTES;
				$pixels .= substr($rgba, $offset, self::RGBA_BYTES);
			}
		}
		return new Skin113($skinId, $pixels);
	}
}
