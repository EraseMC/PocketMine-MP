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


use pocketmine\data\bedrock\item\ItemTypeSerializeException;
use pocketmine\item\Durable;
use pocketmine\item\Item;
use pocketmine\item\ItemBlock;
use pocketmine\nbt\LittleEndianNbtSerializer;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\ShortTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\nbt\TreeRoot;
use pocketmine\network\mcpe\convert\ItemTranslator;
use pocketmine\network\mcpe\convert\TypeConverter;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStack;
use pocketmine\utils\Filesystem;
use pocketmine\world\format\io\GlobalItemDataHandlers;
use function array_values;
use function dirname;
use function in_array;
use function json_decode;
use function max;
use function min;
use function strlen;
use const JSON_THROW_ON_ERROR;

/**
 * @phpstan-type ItemDefinition array{name: string, meta: non-empty-list<int>, maxDamage?: int, metaFallbacks?: array<int, int>}
 * @phpstan-type Mapping array{int, int|null}|array{block: array<int, array{int, int}>}
 */
final class ItemMap113{
	private const FALLBACK_ITEM = 339;
	private const INFO_UPDATE = 248;
	private const INFO_UPDATE2 = 249;
	private const LAST_ENCHANTMENT = 26;

	/** @var array<int, Mapping>|null */
	private static ?array $map = null;
	/** @var array<int, ItemDefinition>|null */
	private static ?array $items = null;
	private static ?BlockMap113 $blocks = null;
	/** @var array<string, array{int, int}>|null */
	private static ?array $coreFallbacks = null;
	/** @var array<string, string|array<int|'*', string>> */
	private static array $blockFallbacks;
	/** @var array<int, array{name: string, meta: list<int>}> */
	private static array $blockDefinitions;

	public static function isKnownLegacyItem(int $id, int $meta) : bool{
		self::load();
		if($id <= 0 || $id === self::INFO_UPDATE || $id === self::INFO_UPDATE2 || $id === 255 || $meta < 0){
			return false;
		}
		$item = self::$items[$id] ?? null;
		return isset($item['maxDamage']) ? $meta <= $item['maxDamage'] :
			in_array($meta, $item['meta'] ?? self::$blockDefinitions[$id]['meta'] ?? [], true);
	}

	public static function toExactLegacy(Item $item) : ?ItemStack113{
		if($item->isNull()){
			return null;
		}
		$converter = TypeConverter::getInstance(BlockMap113::BASE_PROTOCOL);
		$identity = $converter->getItemTranslator()->toNetworkIdQuiet($item);
		if($identity === null){
			return null;
		}
		[$id, $meta, $runtimeId] = $identity;
		if($id === self::INFO_UPDATE || $id === self::INFO_UPDATE2 || $id === 255){
			return null;
		}
		$legacy = self::toLegacy($item, markFallback: false);
		if($legacy->id === 0){
			return null;
		}
		if(isset(self::$map[$id]['block']) && $runtimeId !== null){
			$dictionary = $converter->getBlockTranslator()->getBlockStateDictionary();
			$name = $dictionary->generateDataFromStateId($runtimeId)?->getName();
			if($name === null){
				return null;
			}
			$blockMeta = $dictionary->getMetaFromStateId($runtimeId) ?? $meta;
			$fallback = self::$blockFallbacks[$name] ?? null;
			if(is_array($fallback)){
				$fallback = $fallback[$blockMeta] ?? $fallback['*'] ?? null;
			}
			$definition = self::$blockDefinitions[$legacy->id] ?? null;
			return $fallback === null && $definition !== null &&
				$definition['name'] === $name && in_array($blockMeta, $definition['meta'], true) ? $legacy : null;
		}
		$damage = $item instanceof Durable ? $item->getDamage() : $meta;
		return $legacy->id === $id && $legacy->meta === $damage ? $legacy : null;
	}

	public static function fromServerPacket(ItemStack $network, ?Item $source) : ItemStack113{
		return self::toLegacy($network->getId() === self::INFO_UPDATE && $source !== null &&
			$network->getCount() === $source->getCount() ? $source : $network);
	}

	/** @return array{int, int} */
	public static function toLegacyId(int $id, int $meta, int $blockRuntimeId = ItemTranslator::NO_BLOCK_RUNTIME_ID) : array{
		self::load();
		$mapping = self::$map[$id] ?? [self::FALLBACK_ITEM, 0];
		if(isset($mapping['block'])){
			if($blockRuntimeId !== ItemTranslator::NO_BLOCK_RUNTIME_ID){
				try{
					$legacy = (self::$blocks ??= new BlockMap113())->toLegacy($blockRuntimeId);
					return self::visibleId($legacy >> 4, $legacy & 15);
				}catch(\OutOfBoundsException){
					// Use the item variant if the packet did not carry a 407 block state.
				}
			}
			$first = array_key_first($mapping['block']) ?? throw new \LogicException("Missing block variants for item $id");
			return self::visibleId(...($mapping['block'][$meta] ?? $mapping['block'][0] ?? $mapping['block'][$first]));
		}

		[$legacyId, $fixedMeta] = $mapping;
		if($fixedMeta !== null){
			return self::visibleId($legacyId, $fixedMeta);
		}
		$item = self::$items[$legacyId] ?? throw new \LogicException("Unknown 1.1 item $legacyId");
		return [$legacyId, isset($item['maxDamage']) ?
			max(0, min($meta, $item['maxDamage'])) :
			(in_array($meta, $item['meta'], true) ? $meta : ($item['metaFallbacks'][$meta] ?? 0))];
	}

	/** @return array{int, int} */
	private static function visibleId(int $id, int $meta) : array{
		return $id === self::INFO_UPDATE || $id === self::INFO_UPDATE2 || $id === 255 ? [self::FALLBACK_ITEM, 0] : [$id, $meta];
	}

	public static function toLegacy(ItemStack|Item $item, bool $markFallback = true) : ItemStack113{
		if($item instanceof Item){
			if($item->isNull()){
				return new ItemStack113(0);
			}
			$converter = TypeConverter::getInstance(BlockMap113::BASE_PROTOCOL);
			if($converter->getItemTranslator()->toNetworkIdQuiet($item) !== null){
				return self::toLegacy($converter->coreItemStackToNet($item), $markFallback);
			}
			self::load();
			try{
				$name = GlobalItemDataHandlers::getSerializer()->serializeType($item)->getName();
			}catch(ItemTypeSerializeException){
				$name = "";
			}
			$replacement = self::$coreFallbacks[$name] ?? null;
			if($replacement === null && $item instanceof ItemBlock){
				$legacy = (self::$blocks ??= new BlockMap113())->toLegacyFromInternal($item->getBlock()->getStateId());
				if($legacy !== 0){
					$replacement = self::visibleId($legacy >> 4, $legacy & 15);
				}
			}
			[$id, $meta] = $replacement ?? [self::FALLBACK_ITEM, 0];
			if($item instanceof Durable && isset(self::$items[$id]['maxDamage'])){
				$meta = min($item->getDamage(), self::$items[$id]['maxDamage']);
			}
			$tag = self::legacyTag($item->getNamedTag());
			if($markFallback){
				$tag->setLong("EraseMC113State", $item->getStateId());
			}
			return new ItemStack113($id, $meta, min($item->getCount(), 255), self::wireTag($tag));
		}
		$id = $item->getId();
		[$legacyId, $meta] = self::toLegacyId($id, $item->getMeta(), $item->getBlockRuntimeId());
		if($legacyId === 0 || $item->getCount() <= 0){
			return new ItemStack113(0);
		}

		$extra = $item->getRawExtraData() === "" ? null :
			TypeConverter::getInstance(BlockMap113::BASE_PROTOCOL)->deserializeItemStackExtraData($item->getRawExtraData(), $id);
		$source = $extra?->getNbt();
		$tag = self::legacyTag($source);
		$itemData = self::$items[$legacyId] ?? null;
		$damage = $source?->getTag("Damage");
		if(isset($itemData['maxDamage']) && $damage instanceof IntTag){
			$meta = max(0, min($damage->getValue(), $itemData['maxDamage']));
		}
		if($markFallback && ($id !== $legacyId || ($damage === null && $meta !== $item->getMeta()))){
			$tag->setInt("EraseMC113Id", $id)->setInt("EraseMC113Meta", $item->getMeta());
			if($item->getBlockRuntimeId() !== ItemTranslator::NO_BLOCK_RUNTIME_ID){
				$tag->setInt("EraseMC113Block", $item->getBlockRuntimeId());
			}
		}

		return ItemStack113::fromWire(
			$legacyId, $meta, min($item->getCount(), 255), self::wireTag($tag),
			array_values($extra?->getCanPlaceOn() ?? []), array_values($extra?->getCanDestroy() ?? [])
		);
	}

	private static function wireTag(CompoundTag $tag) : string{
		$nbt = $tag->count() !== 0 ? (new LittleEndianNbtSerializer())->write(new TreeRoot($tag)) : "";
		return strlen($nbt) <= 0xffff ? $nbt : "";
	}

	/**
	 * The server stack resolves any ambiguity when several network items share a 1.1 representation.
	 */
	public static function matchServerStack(ItemStack113 $client, ItemStack $server) : ?ItemStack{
		$expected = self::toLegacy($server);
		return $client->id === $expected->id && $client->meta === $expected->meta ? $server : null;
	}

	private static function legacyTag(?CompoundTag $source) : CompoundTag{
		$tag = CompoundTag::create();
		if($source === null){
			return $tag;
		}
		$display = $source->getTag("display");
		if($display instanceof CompoundTag){
			$legacyDisplay = CompoundTag::create();
			if(($name = $display->getTag("Name")) instanceof StringTag){
				$legacyDisplay->setTag("Name", $name);
			}
			if(($lore = $display->getListTag("Lore", StringTag::class)) !== null){
				$legacyDisplay->setTag("Lore", $lore);
			}
			if($legacyDisplay->count() !== 0){
				$tag->setTag("display", $legacyDisplay);
			}
		}
		$enchantments = [];
		$sourceEnchantments = $source->getListTag("ench", CompoundTag::class);
		foreach($sourceEnchantments ?? [] as $enchantment){
			$id = $enchantment->getTag("id");
			$level = $enchantment->getTag("lvl");
			if($id instanceof ShortTag && $level instanceof ShortTag && $id->getValue() >= 0 && $id->getValue() <= self::LAST_ENCHANTMENT){
				$enchantments[] = CompoundTag::create()->setTag("id", $id)->setTag("lvl", $level);
			}
		}
		if($enchantments !== []){
			$tag->setTag("ench", new ListTag($enchantments));
		}
		foreach(["Unbreakable", "RepairCost", "customColor", "map_uuid", "map_name_index", "map_display_players"] as $name){
			if(($value = $source->getTag($name)) !== null){
				$tag->setTag($name, $value);
			}
		}
		return $tag;
	}

	private static function load() : void{
		if(self::$map !== null){
			return;
		}
		$path = dirname(__DIR__, 6) . "/resources/legacy113/";
		/** @var array<int, ItemDefinition> $items */
		$items = json_decode(Filesystem::fileGetContents($path . "items-1.1.json"), true, flags: JSON_THROW_ON_ERROR);
		/** @var array<int, Mapping> $map */
		$map = json_decode(Filesystem::fileGetContents($path . "item-map.json"), true, flags: JSON_THROW_ON_ERROR);
		/** @var array<string, array{int, int}> $coreFallbacks */
		$coreFallbacks = json_decode(Filesystem::fileGetContents($path . "item-fallbacks-after-407.json"), true, flags: JSON_THROW_ON_ERROR);
		/** @var array<string, string|array<int|'*', string>> $blockFallbacks */
		$blockFallbacks = json_decode(Filesystem::fileGetContents($path . "block-fallbacks.json"), true, flags: JSON_THROW_ON_ERROR);
		/** @var array<int, array{name: string, meta: list<int>}> $blockDefinitions */
		$blockDefinitions = json_decode(Filesystem::fileGetContents($path . "blocks-1.1.json"), true, flags: JSON_THROW_ON_ERROR);
		self::$items = $items;
		self::$coreFallbacks = $coreFallbacks;
		self::$blockFallbacks = $blockFallbacks;
		self::$blockDefinitions = $blockDefinitions;
		self::$map = $map;
	}
}
