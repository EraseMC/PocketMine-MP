<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\convert;

use PHPUnit\Framework\TestCase;
use pocketmine\network\mcpe\legacy\v113\protocol\types\MetadataProperty113;
use pocketmine\network\mcpe\legacy\v113\session\EntityState;
use pocketmine\network\mcpe\protocol\types\entity\ByteMetadataProperty;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataFlags as Flags;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataProperties as Properties;
use pocketmine\network\mcpe\protocol\types\entity\LongMetadataProperty;
use pocketmine\network\mcpe\protocol\types\entity\ShortMetadataProperty;
use pocketmine\network\mcpe\protocol\types\entity\StringMetadataProperty;
use function str_repeat;
use function strlen;
use function substr;

final class StageThreeConvertersTest extends TestCase{
	public function testMetadataFlagsAndProperties() : void{
		$state = new EntityState();
		$metadata = MetadataMap113::convert([
			Properties::FLAGS => new LongMetadataProperty(
				(1 << Flags::SNEAKING) | (1 << Flags::SPRINTING) | (1 << Flags::INVISIBLE) |
				(1 << Flags::BREATHING) | (1 << Flags::CAN_SHOW_NAMETAG) | (1 << Flags::WALKER)
			),
			Properties::NAMETAG => new StringMetadataProperty("Player"),
			Properties::MAX_AIR => new ShortMetadataProperty(300),
			Properties::LEAD_HOLDER_EID => new LongMetadataProperty(42),
			Properties::SCORE_TAG => new StringMetadataProperty("Unsupported"),
		], 1, $state);
		$baseFlags = (1 << 1) | (1 << 3) | (1 << 5) | (1 << 14) | (1 << 33);
		self::assertEquals([
			0 => new MetadataProperty113(MetadataProperty113::LONG, $baseFlags),
			4 => new MetadataProperty113(MetadataProperty113::STRING, "Player"),
			43 => new MetadataProperty113(MetadataProperty113::SHORT, 300),
			38 => new MetadataProperty113(MetadataProperty113::LONG, 42),
		], $metadata);

		$always = MetadataMap113::convert([Properties::ALWAYS_SHOW_NAMETAG => new ByteMetadataProperty(1)], 1, $state);
		self::assertSame($baseFlags | (1 << 15), $always[0]->value);
		$flagsOnly = MetadataMap113::convert([Properties::FLAGS => new LongMetadataProperty(0)], 1, $state);
		self::assertSame(1 << 15, $flagsOnly[0]->value);
		$hover = MetadataMap113::convert([Properties::ALWAYS_SHOW_NAMETAG => new ByteMetadataProperty(0)], 1, $state);
		self::assertSame(0, $hover[0]->value);
	}

	public function testClassicSkinsAndNearestNeighborDownsampling() : void{
		$pixel = "\x10\x20\x30\xff";
		foreach([32, 64] as $height){
			$rgba = str_repeat($pixel, 64 * $height);
			$converted = SkinConverter113::convertImage("classic", 64, $height, $rgba);
			self::assertSame($rgba, $converted->rgba);
			self::assertSame("classic", $converted->skinId);
		}
		$odd = "\xff\x00\x00\xff";
		$evenRow = str_repeat($pixel . $odd, 64);
		$oddRow = str_repeat($odd, 128);
		$converted = SkinConverter113::convertImage("hd", 128, 128, str_repeat($evenRow . $oddRow, 64));
		self::assertSame(str_repeat($pixel, 64 * 64), $converted->rgba);
		self::assertSame(16384, strlen($converted->rgba));
		self::assertSame("hd", $converted->skinId);
	}

	public function testInvalidAndPersonaSkinsUseSteve() : void{
		$steve = SkinConverter113::defaultSkin();
		self::assertSame(16384, strlen($steve->rgba));
		self::assertStringContainsString("\xff", $steve->rgba);
		self::assertSame($steve, SkinConverter113::convertImage("broken", 128, 128, substr($steve->rgba, 0, 100)));
		self::assertSame($steve, SkinConverter113::convertImage("wrong layout", 32, 128, $steve->rgba));
		self::assertSame($steve, SkinConverter113::convertImage("persona", 64, 64, $steve->rgba, true));
	}

	public function testTextSanitizerPreservesLegacyFormatting() : void{
		self::assertSame("§cПривет §6Gold§r!", TextSanitizer113::clean("§cПривет\u{E010}\u{F8FF} \u{1F600}§gGold§r!"));
		self::assertSame("§4Red§3Blue§lBold", TextSanitizer113::clean("§mRed§3Blue§lBold"));
	}
}
