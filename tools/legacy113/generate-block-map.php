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

use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\network\mcpe\convert\BlockTranslator;
use pocketmine\network\mcpe\legacy\v113\convert\BlockMap113;
use pocketmine\network\mcpe\protocol\serializer\NetworkNbtSerializer;
use pocketmine\utils\Filesystem;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$root = dirname(__DIR__, 2);
$resources = "$root/resources/legacy113";
/** @var Closure(string) : array<array-key, mixed> $readJson */
$readJson = static function(string $file) : array{
	$data = json_decode(Filesystem::fileGetContents($file), true, flags: JSON_THROW_ON_ERROR);
	if(!is_array($data)){
		throw new RuntimeException("Expected an array or object in $file");
	}
	return $data;
};
/** @var array<int, array{name: string, meta: non-empty-list<int>}> $blocks */
$blocks = $readJson("$resources/blocks-1.1.json");
/** @var array<string, string|array<int|'*', string>> $fallbacks */
$fallbacks = $readJson("$resources/block-fallbacks.json");
/** @var array<string, array{runtime_id: int}> $items */
$items = $readJson("$root/vendor/erasemc/bedrock-data/required_item_list-1.16.0.json");
$idsByName = array_column($blocks, 'name');
$idsByName = array_combine($idsByName, array_keys($blocks));

$translator = BlockTranslator::loadFromProtocolId(BlockMap113::BASE_PROTOCOL);
$dictionary = $translator->getBlockStateDictionary();
$rawPalette = $translator->getLegacyNetworkPalette() ?? throw new RuntimeException("Missing the 1.16.0 wire palette");
$palette = (new NetworkNbtSerializer())->read($rawPalette)->getTag();
if(!$palette instanceof ListTag || ($entries = $palette->cast(CompoundTag::class)) === null){
	throw new RuntimeException("Expected a list of block states in the 1.16.0 wire palette");
}
$networkStates = $entries->getValue();

$map = [];
foreach($dictionary->getStates() as $runtimeId => $state){
	$name = $state->getOldBlockStateData()?->getName() ?? $state->getStateName();
	$networkBlockId = $networkStates[$runtimeId]->getShort('id');
	$itemId = $items[$name]['runtime_id'] ?? null;
	// Air, block items with a separate ID and entries without an item use the numerical ID in the wire palette.
	$id = $itemId === $networkBlockId ? $itemId : $networkBlockId;
	$meta = $state->getMeta();

	$fallback = $fallbacks[$name] ?? null;
	if(is_array($fallback)){
		$fallback = $fallback[$meta] ?? $fallback['*'] ?? null;
	}
	if($fallback !== null){
		if(preg_match('/^([0-9]+):([0-9]+)$/D', $fallback, $fixed) === 1){
			$id = (int) $fixed[1];
			$meta = (int) $fixed[2];
			if(!in_array($meta, $blocks[$id]['meta'] ?? [], true)){
				throw new RuntimeException("Invalid 1.1 fallback for $name: $fallback");
			}
			$map[] = [$id, $meta];
			continue;
		}
		$id = $idsByName["minecraft:$fallback"] ?? throw new RuntimeException("Unknown 1.1 fallback for $name: $fallback");
	}elseif(($blocks[$id]['name'] ?? null) !== $name){
		throw new RuntimeException("Missing 1.1 fallback for $name (ID $id, meta $meta)");
	}

	// 407 compacts the bits of log2 and leaves2, splits the door hinge into bit 4,
	// and uses a six-way direction for frames. Convert those layouts before validating the meta.
	$meta = match($id){
		24, 179 => min($meta, 2),
		64, 71, 193, 194, 195, 196, 197 => ($meta & 8) === 0 ? $meta & 7 : 8 | (($meta >> 4) & 1),
		70, 72 => (int) ($meta !== 0),
		161, 162 => ($meta & 1) | (($meta & 6) << 1),
		199 => [0, 0, 3, 2, 1, 0][$meta & 7],
		default => $meta,
	};
	$valid = $blocks[$id]['meta'];
	if(!in_array($meta, $valid, true)){
		$mask = array_reduce($valid, static fn(int $mask, int $value) : int => $mask | $value, 0);
		$meta &= $mask;
		if(!in_array($meta, $valid, true)){
			$meta = $valid[0];
		}
	}
	$map[] = [$id, $meta];
}

$rows = array_map(static fn(array $pair) : string => '  ' . json_encode($pair, JSON_THROW_ON_ERROR), $map);
Filesystem::safeFilePutContents("$resources/block-map.json", "[\n" . implode(",\n", $rows) . "\n]\n");
printf("Generated %d mappings for protocol %d.\n", count($map), BlockMap113::BASE_PROTOCOL);
