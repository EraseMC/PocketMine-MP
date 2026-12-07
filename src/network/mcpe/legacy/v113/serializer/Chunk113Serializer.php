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

namespace pocketmine\network\mcpe\legacy\v113\serializer;

use pocketmine\block\RuntimeBlockStateRegistry;
use pocketmine\block\tile\Chest;
use pocketmine\block\tile\HangingSign;
use pocketmine\block\tile\Sign;
use pocketmine\block\tile\Tile;
use pocketmine\data\bedrock\BiomeIds;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\TreeRoot;
use pocketmine\network\mcpe\legacy\v113\convert\BlockMap113;
use pocketmine\network\mcpe\protocol\serializer\NetworkNbtSerializer;
use pocketmine\utils\Filesystem;
use pocketmine\world\format\Chunk;
use pocketmine\world\format\SubChunk;
use function array_fill;
use function array_key_last;
use function chr;
use function dirname;
use function json_decode;
use function max;
use function min;
use function ord;
use function pack;
use function str_repeat;
use const JSON_THROW_ON_ERROR;

final class Chunk113Serializer{
	private const SIDE = 16;
	private const SECTION_COUNT = 16;

	/** @var array<int, int>|null */
	private static ?array $biomeIds = null;

	/** @var list<string> */
	private array $skyColumns = [];

	public function __construct(private BlockMap113 $blockMap = new BlockMap113()){
		if(self::$biomeIds === null){
			/** @var array<int, int> $biomeIds */
			$biomeIds = json_decode(Filesystem::fileGetContents(dirname(__DIR__, 6) . "/resources/legacy113/biome-map.json"), true, flags: JSON_THROW_ON_ERROR);
			self::$biomeIds = $biomeIds;
		}
		for($dark = 0; $dark <= self::SIDE; ++$dark){
			$this->skyColumns[] = str_repeat("\x00", $dark >> 1) .
				(($dark & 1) !== 0 ? "\xf0" : "") .
				str_repeat("\xff", (self::SIDE - $dark) >> 1);
		}
	}

	public function serialize(Chunk $chunk, int $chunkX, int $chunkZ) : string{
		$sections = [];
		$surfaces = array_fill(0, self::SIDE * self::SIDE, -1);
		$skySurfaces = $surfaces;
		for($sectionY = 0; $sectionY < self::SECTION_COUNT; ++$sectionY){
			$section = $chunk->getSubChunk($sectionY);
			if(!$section->isEmptyFast()){
				$blocks = $this->serializeBlocks($section, $sectionY << 4, $surfaces, $skySurfaces);
				if($blocks !== null){
					$sections[$sectionY] = $blocks;
				}
			}
		}

		$count = (array_key_last($sections) ?? -1) + 1;
		$heightMap = [];
		$biomes = "";
		$lightPopulated = $chunk->isLightPopulated() === true;
		foreach($surfaces as $column => $surface){
			$x = $column & 15;
			$z = $column >> 4;
			// Without computed light, sky light is estimated from the highest block that stops it. Barriers, glass and
			// invisible bedrock ceilings over arenas let it through and must not darken everything below them.
			$height = $lightPopulated ? $chunk->getHeightMap($x, $z) : $skySurfaces[$column] + 1;
			$heightMap[] = $height > 256 ? $surface + 1 : max(0, $height);
			$biomeY = max(0, $surface);
			$biome = $chunk->getSubChunk($biomeY >> 4)->getBiomeArray()->get($x, $biomeY & 15, $z);
			$biomes .= chr(self::$biomeIds[$biome] ?? BiomeIds::PLAINS);
		}

		$data = chr($count);
		$emptyBlocks = str_repeat("\x00", 4096 + 2048);
		for($sectionY = 0; $sectionY < $count; ++$sectionY){
			$section = $chunk->getSubChunk($sectionY);
			// LightArray already uses XZY and stores the lower Y of each pair in the low nibble.
			$sky = $lightPopulated ? $section->getBlockSkyLightArray()->getData() : $this->unpopulatedSky($sectionY << 4, $heightMap);
			$data .= "\x00" . ($sections[$sectionY] ?? $emptyBlocks) . $sky . $section->getBlockLightArray()->getData();
		}
		// Unsigned byte border count and signed VarInt extra-data count, both zero.
		$data .= pack("v*", ...$heightMap) . $biomes . "\x00\x00";

		if($count !== 0){
			$nbtSerializer = new NetworkNbtSerializer();
			foreach($chunk->getTiles() as $tile){
				$pos = $tile->getPosition();
				$x = $pos->getFloorX();
				$y = $pos->getFloorY();
				$z = $pos->getFloorZ();
				if(($x >> 4) !== $chunkX || ($z >> 4) !== $chunkZ || $y < 0 || !isset($sections[$y >> 4])){
					continue;
				}
				$id = ord($sections[$y >> 4][(($x & 15) << 8) | (($z & 15) << 4) | ($y & 15)]);
				$tag = self::tileTag($tile, $id, $x, $y, $z);
				if($tag !== null){
					$data .= $nbtSerializer->write(new TreeRoot($tag));
				}
			}
		}

		return $data;
	}

	/**
	 * @param array<int, int> $surfaces    highest non-air block per column
	 * @param array<int, int> $skySurfaces highest block per column that blocks direct sky light
	 */
	private function serializeBlocks(SubChunk $section, int $baseY, array &$surfaces, array &$skySurfaces) : ?string{
		$layers = $section->getBlockLayers();
		$map = [];
		$blocksSky = [];
		$registry = RuntimeBlockStateRegistry::getInstance();
		foreach($layers as $layer){
			foreach($layer->getPalette() as $stateId){
				$map[$stateId] ??= $this->blockMap->toLegacyFromInternal($stateId);
				$blocksSky[$stateId] ??= isset($registry->blocksDirectSkyLight[$stateId]);
			}
		}
		$primary = $layers[0];
		// A second layer can supply water where the primary layer is air. A solid primary block takes precedence.
		$secondary = $layers[1] ?? null;
		$ids = str_repeat("\x00", 4096);
		$meta = str_repeat("\x00", 2048);
		$hasBlocks = false;
		for($x = 0; $x < self::SIDE; ++$x){
			for($z = 0; $z < self::SIDE; ++$z){
				$offset = ($x << 8) | ($z << 4);
				$surface = -1;
				for($y = self::SIDE - 1; $y >= 0; --$y){
					if($blocksSky[$primary->get($x, $y, $z)] || ($secondary !== null && $blocksSky[$secondary->get($x, $y, $z)])){
						$skySurfaces[($z << 4) | $x] = $baseY + $y;
						break;
					}
				}
				for($y = 0; $y < self::SIDE; $y += 2){
					$low = $map[$primary->get($x, $y, $z)];
					$high = $map[$primary->get($x, $y + 1, $z)];
					if($secondary !== null){
						$low = $low === 0 ? $map[$secondary->get($x, $y, $z)] : $low;
						$high = $high === 0 ? $map[$secondary->get($x, $y + 1, $z)] : $high;
					}
					if(($low | $high) !== 0){
						$index = $offset | $y;
						$ids[$index] = chr($low >> 4);
						$ids[$index + 1] = chr($high >> 4);
						$meta[$index >> 1] = chr(($low & 15) | (($high & 15) << 4));
						$surface = $high !== 0 ? $y + 1 : $y;
					}
				}
				if($surface >= 0){
					$hasBlocks = true;
					$surfaces[($z << 4) | $x] = $baseY + $surface;
				}
			}
		}

		return $hasBlocks ? $ids . $meta : null;
	}

	/** @param list<int> $heights */
	private function unpopulatedSky(int $baseY, array $heights) : string{
		$bytes = "";
		for($x = 0; $x < self::SIDE; ++$x){
			for($z = 0; $z < self::SIDE; ++$z){
				$dark = min(self::SIDE, max(0, $heights[($z << 4) | $x] - $baseY));
				$bytes .= $this->skyColumns[$dark];
			}
		}
		return $bytes;
	}

	private static function tileTag(Tile $tile, int $id, int $x, int $y, int $z) : ?CompoundTag{
		if($tile instanceof Sign && !$tile instanceof HangingSign && ($id === 63 || $id === 68)){
			$tag = CompoundTag::create()->setString(Tile::TAG_ID, "Sign");
			foreach($tile->getText()->getLines() as $index => $line){
				$tag->setString("Text" . ($index + 1), $line);
			}
		}elseif($tile instanceof Chest && ($id === 54 || $id === 146)){
			$tag = CompoundTag::create()->setString(Tile::TAG_ID, "Chest");
			if($tile->isPaired()){
				// The pair may live in an unloaded chunk. Its coordinates are present in the save data.
				$saved = $tile->saveNBT();
				$tag->setInt(Chest::TAG_PAIRX, $saved->getInt(Chest::TAG_PAIRX));
				$tag->setInt(Chest::TAG_PAIRZ, $saved->getInt(Chest::TAG_PAIRZ));
			}
			if($tile->hasName()){
				$tag->setString("CustomName", $tile->getName());
			}
		}else{
			return null;
		}

		return $tag->setInt(Tile::TAG_X, $x)->setInt(Tile::TAG_Y, $y)->setInt(Tile::TAG_Z, $z);
	}
}
