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

use PHPUnit\Framework\TestCase;
use pocketmine\block\utils\SlabType;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Facing;
use pocketmine\network\mcpe\convert\BlockTranslator;
use pocketmine\utils\Filesystem;
use function array_keys;
use function dirname;
use function json_decode;
use const JSON_THROW_ON_ERROR;

final class BlockMap113Test extends TestCase{
	public function testAllNetworkStatesAreValid() : void{
		$dictionary = BlockTranslator::loadFromProtocolId(BlockMap113::BASE_PROTOCOL)->getBlockStateDictionary();
		/** @var array<int, array{name: string, meta: list<int>}> $blocks */
		$blocks = json_decode(Filesystem::fileGetContents(dirname(__DIR__, 5) . "/resources/legacy113/blocks-1.1.json"), true, flags: JSON_THROW_ON_ERROR);
		/** @var list<array{int, int}> $pairs */
		$pairs = json_decode(Filesystem::fileGetContents(dirname(__DIR__, 5) . "/resources/legacy113/block-map.json"), true, flags: JSON_THROW_ON_ERROR);
		$runtimeIds = array_keys($dictionary->getStates());
		self::assertSame($runtimeIds, array_keys($pairs));

		$map = new BlockMap113();
		foreach($runtimeIds as $runtimeId){
			$packed = $map->toLegacy($runtimeId);
			$id = $packed >> 4;
			$meta = $packed & 15;
			self::assertArrayHasKey($id, $blocks, "runtime ID $runtimeId");
			self::assertContains($meta, $blocks[$id]["meta"], "runtime ID $runtimeId ($id:$meta)");
			self::assertSame([$id, $meta], $pairs[$runtimeId]);
		}
	}

	public function testKnownNetworkStatesAndFallbacks() : void{
		$map = new BlockMap113();
		$dictionary = BlockTranslator::loadFromProtocolId(BlockMap113::BASE_PROTOCOL)->getBlockStateDictionary();
		$cases = [
			["stone", 0, 1, 0],
			["stone", 1, 1, 1],
			["planks", 0, 5, 0],
			["planks", 1, 5, 1],
			["glass", 0, 20, 0],
			["sandstone", 3, 24, 2],
			["standing_sign", 11, 63, 11],
			["wall_sign", 4, 68, 4],
			["oak_stairs", 6, 53, 6],
			["spruce_stairs", 3, 134, 3],
			["stone_slab", 1, 44, 1],
			["stone_slab", 9, 44, 9],
			["wooden_slab", 1, 158, 1],
			["wooden_slab", 9, 158, 9],
			["double_stone_slab", 4, 43, 4],
			["torch", 1, 50, 1],
			["torch", 5, 50, 5],
			["barrier", 0, 95, 0],
			["crimson_stairs", 6, 53, 6],
			["warped_planks", 0, 5, 0],
			["crimson_slab", 1, 158, 8],
			["hard_stained_glass", 14, 241, 14],
			["concrete", 14, 236, 14],
			["stained_hardened_clay", 9, 159, 9],
			["coral_block", 4, 236, 14],
			["netherite_block", 0, 42, 0],
			["stone_slab2", 12, 44, 13],
			["leaves2", 7, 161, 13],
			["log2", 5, 162, 9],
			["wooden_door", 24, 64, 9],
		];
		foreach(["flowing_water" => 8, "water" => 9, "flowing_lava" => 10, "lava" => 11, "wool" => 35] as $name => $id){
			for($meta = 0; $meta < 16; ++$meta){
				$cases[] = [$name, $meta, $id, $meta];
			}
		}
		for($face = 2; $face < 6; ++$face){
			$cases[] = ["chest", $face, 54, $face];
		}
		foreach($cases as [$name, $meta, $id, $expectedMeta]){
			$runtimeId = $dictionary->lookupStateIdFromOriginalIdMeta("minecraft:$name", $meta);
			self::assertNotNull($runtimeId, "$name:$meta");
			self::assertSame(($id << 4) | $expectedMeta, $map->toLegacy($runtimeId), "$name:$meta");
		}
	}

	public function testInternalStatesUseTheBasePalette() : void{
		$map = new BlockMap113();
		$cases = [
			[VanillaBlocks::GRANITE(), 1, 1],
			[VanillaBlocks::SPRUCE_PLANKS(), 5, 1],
			[VanillaBlocks::CHEST()->setFacing(Facing::WEST), 54, 4],
			[VanillaBlocks::OAK_SIGN()->setRotation(13), 63, 13],
			[VanillaBlocks::OAK_SLAB()->setSlabType(SlabType::TOP), 158, 8],
			[VanillaBlocks::TORCH(), 50, 5],
			[VanillaBlocks::DEEPSLATE(), 1, 0],
			[VanillaBlocks::COPPER(), 42, 0],
			[VanillaBlocks::CUT_COPPER(), 45, 0],
			[VanillaBlocks::CHERRY_SLAB()->setSlabType(SlabType::TOP), 158, 8],
			[VanillaBlocks::CHERRY_STAIRS()->setFacing(Facing::NORTH)->setUpsideDown(true), 53, 7],
		];
		foreach($cases as [$block, $id, $meta]){
			self::assertSame(($id << 4) | $meta, $map->toLegacyFromInternal($block->getStateId()), $block->getName());
		}
	}
}
