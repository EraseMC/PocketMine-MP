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
use pocketmine\utils\Utils;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$root = dirname(__DIR__, 2);
$resources = "$root/resources/legacy113";
$references = $argv[1] ?? 'D:/EraseMC/tools/legacy113-ref';
$pmmp = "$references/pmmp-113/src/pocketmine";
$steadfast = "$references/steadfast2-113/src/pocketmine";
$nukkit = "$references/nukkit-113/src/main/java/cn/nukkit";
$readJson = static fn(string $path) : mixed => json_decode(Filesystem::fileGetContents($path), true, flags: JSON_THROW_ON_ERROR);
$readConstants = static function(string $path, string $pattern) : array{
	preg_match_all($pattern, Filesystem::fileGetContents($path), $matches, PREG_SET_ORDER);
	$byId = [];
	foreach($matches as [, $name, $id]){
		$byId[(int) $id][] = strtolower($name);
	}
	return $byId;
};
$alphaIds = $readConstants("$pmmp/item/ItemIds.php", '/\b([A-Z][A-Z_0-9]+)\s*=\s*(\d+)\b/');
$steadfastIds = $readConstants("$steadfast/item/Item.php", '/\bconst\s+([A-Z][A-Z_0-9]+)\s*=\s*(\d+)\b/');
$nukkitIds = $readConstants("$nukkit/item/Item.java", '/\bpublic static final int ([A-Z][A-Z_0-9]+)\s*=\s*(\d+)\b/');
/** @var array<string, array{runtime_id: int}> $registry */
$registry = $readJson("$root/vendor/erasemc/bedrock-data/required_item_list-1.16.0.json");
/** @var array{variants: array<int, list<int>>, durability: array<int, int>, metaFallbacks: array<int, array<int, int>>, items: array<string, array{int, int|null}>} $rules */
$rules = $readJson("$resources/item-fallbacks.json");
/** @var array<int, array{name: string, meta: list<int>}> $blocks */
$blocks = $readJson("$resources/blocks-1.1.json");

$legacyItems = [];
foreach($alphaIds as $id => $names){
	if(isset($steadfastIds[$id]) || isset($nukkitIds[$id])){
		$legacyItems[$id] = ['name' => $names[0], 'meta' => [0]];
	}
}
/** @var list<array{id: int, damage: int}> $creative */
$creative = $readJson("$pmmp/resources/creativeitems.json");
foreach($creative as $entry){
	if(isset($legacyItems[$entry['id']])){
		$legacyItems[$entry['id']]['meta'][] = $entry['damage'];
	}
}
if(array_diff_key($rules['variants'] + $rules['durability'] + $rules['metaFallbacks'], $legacyItems) !== []){
	throw new RuntimeException("Item metadata rules reference an unknown 1.1 item");
}
foreach($legacyItems as $id => $entry){
	$metas = array_unique($rules['variants'][$id] ?? $entry['meta']);
	sort($metas);
	$fallbacks = $rules['metaFallbacks'][$id] ?? [];
	foreach($fallbacks as $replacement){
		if(!in_array($replacement, $metas, true)){
			throw new RuntimeException("Invalid 1.1 meta fallback for $id: $replacement");
		}
	}
	$entry['meta'] = $metas;
	if(isset($rules['durability'][$id])){
		$entry['maxDamage'] = $rules['durability'][$id];
	}
	if($fallbacks !== []){
		$entry['metaFallbacks'] = $fallbacks;
	}
	$legacyItems[$id] = $entry;
}
ksort($legacyItems);

$blockMap = new BlockMap113();
$translator = BlockTranslator::loadFromProtocolId(BlockMap113::BASE_PROTOCOL);
$dictionary = $translator->getBlockStateDictionary();
$palette = (new NetworkNbtSerializer())->read($translator->getLegacyNetworkPalette() ?? throw new RuntimeException("Missing 1.16.0 palette"))->getTag();
if(!$palette instanceof ListTag || ($wireStates = $palette->cast(CompoundTag::class)) === null){
	throw new RuntimeException("Expected 1.16.0 block states");
}
$blockItems = [];
$blockItemsById = [];
$wireStates = $wireStates->getValue();
foreach($dictionary->getStates() as $runtimeId => $state){
	$legacy = $blockMap->toLegacy($runtimeId);
	$pair = [$legacy >> 4, $legacy & 15];
	$blockId = $wireStates[$runtimeId]->getShort('id');
	$itemId = $blockId > 255 ? 255 - $blockId : $blockId;
	$blockItemsById[$itemId][$state->getMeta()] ??= $pair;
	$oldState = $state->getOldBlockStateData();
	$name = $oldState?->getName() ?? $state->getStateName();
	$legacyItemName = 'minecraft:item.' . substr($name, 10);
	$key = isset($registry[$legacyItemName]) ? $legacyItemName : $name;
	if(!isset($registry[$key]) || $registry[$key]['runtime_id'] >= 256){
		continue;
	}
	$blockItems[$key][$state->getMeta()] ??= $pair;
}

$map = [0 => [0, 0]];
$missing = [];
foreach(Utils::stringifyKeys($registry) as $name => ['runtime_id' => $id]){
	$replacement = $rules['items'][$name] ?? $rules['items'][str_replace('minecraft:item.', 'minecraft:', $name)] ?? null;
	if($replacement !== null){
		if(!isset($legacyItems[$replacement[0]]) && !isset($blocks[$replacement[0]])){
			throw new RuntimeException("Invalid 1.1 item fallback for $name");
		}
		$map[$id] = $replacement;
	}elseif(isset($blockItems[$name]) || ($id < 256 && isset($blockItemsById[$id]))){
		$variants = $blockItems[$name] ?? $blockItemsById[$id];
		ksort($variants);
		$map[$id] = ['block' => (object) $variants];
	}elseif(isset($legacyItems[$id])){
		$map[$id] = [$id, null];
	}else{
		$missing[] = "$name ($id)";
	}
}
if($missing !== []){
	throw new RuntimeException("Missing 1.1 item mappings: " . implode(', ', $missing));
}
ksort($map);

foreach(['items-1.1.json' => $legacyItems, 'item-map.json' => $map] as $file => $rows){
	$lines = [];
	foreach($rows as $id => $value){
		$lines[] = '  "' . $id . '": ' . json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
	}
	Filesystem::safeFilePutContents("$resources/$file", "{\n" . implode(",\n", $lines) . "\n}\n");
}
printf("Generated %d item mappings for protocol %d.\n", count($map), BlockMap113::BASE_PROTOCOL);
