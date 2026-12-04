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
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks;
use pocketmine\item\PotionType;
use pocketmine\item\VanillaItems;
use pocketmine\nbt\LittleEndianNbtSerializer;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\network\mcpe\convert\TypeConverter;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStack;
use pocketmine\utils\Filesystem;
use pocketmine\utils\Utils;
use pmmp\encoding\ByteBufferWriter;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStackExtraData;
use function dirname;
use function json_decode;
use function range;
use const JSON_THROW_ON_ERROR;

final class ItemMap113Test extends TestCase{
	public function testEvery407IdAndBlockVariantHasAValidLegacyItem() : void{
		$root = dirname(__DIR__, 5);
		/** @var array<string, array{runtime_id: int}> $registry */
		$registry = json_decode(Filesystem::fileGetContents("$root/vendor/erasemc/bedrock-data/required_item_list-1.16.0.json"), true, flags: JSON_THROW_ON_ERROR);
		/** @var array<int, array{int, int|null}|array{block: array<int, array{int, int}>}> $mappings */
		$mappings = json_decode(Filesystem::fileGetContents("$root/resources/legacy113/item-map.json"), true, flags: JSON_THROW_ON_ERROR);
		/** @var array<int, array{meta: list<int>, maxDamage?: int}> $items */
		$items = json_decode(Filesystem::fileGetContents("$root/resources/legacy113/items-1.1.json"), true, flags: JSON_THROW_ON_ERROR);
		/** @var array<int, array{meta: list<int>}> $blocks */
		$blocks = json_decode(Filesystem::fileGetContents("$root/resources/legacy113/blocks-1.1.json"), true, flags: JSON_THROW_ON_ERROR);

		foreach(Utils::stringifyKeys($registry) as $name => ["runtime_id" => $networkId]){
			self::assertArrayHasKey($networkId, $mappings, $name);
			$mapping = $mappings[$networkId];
			$metas = isset($mapping["block"]) ? array_keys($mapping["block"]) : range(0, 63);
			foreach($metas as $variant){
				[$id, $meta] = ItemMap113::toLegacyId($networkId, $variant);
				$definition = $id < 256 ? $blocks[$id] ?? null : $items[$id] ?? null;
				self::assertNotNull($definition, "$name:$variant -> $id:$meta");
				self::assertTrue(
					isset($definition["maxDamage"]) ? $meta >= 0 && $meta <= $definition["maxDamage"] : in_array($meta, $definition["meta"], true),
					"$name:$variant -> $id:$meta"
				);
			}
		}
	}

	public function testKnownItemsFromThe407TypeConverter() : void{
		$converter = TypeConverter::getInstance(BlockMap113::BASE_PROTOCOL);
		$cases = [
			[VanillaItems::DIAMOND_SWORD(), 276, 0],
			[VanillaItems::BOW(), 261, 0],
			[VanillaItems::ARROW(), 262, 0],
			[VanillaItems::ENDER_PEARL(), 368, 0],
			[VanillaItems::POTION()->setType(PotionType::STRONG_HEALING), 373, 22],
			[VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING), 438, 22],
			[VanillaItems::GOLDEN_APPLE(), 322, 0],
			[VanillaItems::STEAK(), 364, 0],
			[VanillaItems::WATER_BUCKET(), 325, 8],
			[VanillaItems::FISHING_ROD(), 346, 0],
			[VanillaItems::SNOWBALL(), 332, 0],
			[VanillaItems::TOTEM(), 450, 0],
			[VanillaBlocks::SPRUCE_PLANKS()->asItem(), 5, 1],
			[VanillaBlocks::DARK_OAK_PLANKS()->asItem(), 5, 5],
			[VanillaBlocks::WOOL()->setColor(DyeColor::RED)->asItem(), 35, 14],
			[VanillaBlocks::WOOL()->setColor(DyeColor::CYAN)->asItem(), 35, 9],
		];
		foreach($cases as [$item, $id, $meta]){
			$wire = ItemMap113::toLegacy($converter->coreItemStackToNet($item));
			self::assertSame([$id, $meta], [$wire->id, $wire->meta], $item->getName());
		}
		self::assertSame(0, ItemMap113::toLegacy(new ItemStack(513, 0, 1, 0, ""))->id);
	}

	public function testFallbackAndVisualNbt() : void{
		$enchantment = static fn(int $id) : CompoundTag => CompoundTag::create()->setShort("id", $id)->setShort("lvl", 2);
		$tag = CompoundTag::create()
			->setInt("Damage", 37)
			->setTag("display", CompoundTag::create()->setString("Name", "Name")->setTag("Lore", new ListTag([new StringTag("Lore")])))
			->setTag("ench", new ListTag([$enchantment(9), $enchantment(33)]))
			->setString("ModernTag", "unused");
		$writer = new ByteBufferWriter();
		(new ItemStackExtraData($tag, [], []))->write($writer);
		$modern = new ItemStack(743, 0, 1, 0, $writer->getData());
		$legacy = ItemMap113::toLegacy($modern);
		self::assertSame([276, 37, 1], [$legacy->id, $legacy->meta, $legacy->count]);
		self::assertSame($modern, ItemMap113::matchServerStack(new ItemStack113(276, 37, 1), $modern));
		self::assertNull(ItemMap113::matchServerStack(new ItemStack113(276, 38, 1), $modern));

		$rewritten = (new LittleEndianNbtSerializer())->read($legacy->nbt)->mustGetCompoundTag();
		self::assertSame(743, $rewritten->getInt("EraseMC113Id"));
		self::assertNull($rewritten->getTag("ModernTag"));
		self::assertNull($rewritten->getTag("Damage"));
		$display = $rewritten->getCompoundTag("display");
		self::assertNotNull($display);
		self::assertSame("Name", $display->getString("Name"));
		self::assertSame("Lore", $display->getListTag("Lore", StringTag::class)?->get(0)->getValue());
		$enchantments = $rewritten->getListTag("ench", CompoundTag::class);
		self::assertNotNull($enchantments);
		self::assertCount(1, $enchantments);
		self::assertSame(9, $enchantments->get(0)->getShort("id"));
	}
}
