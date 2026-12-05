<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\session;

use pocketmine\item\Item;
use pocketmine\item\StringToItemParser;
use pocketmine\item\VanillaItems;
use pocketmine\network\mcpe\legacy\v113\convert\ItemMap113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use function explode;
use function is_array;
use function is_string;
use function preg_match;
use function str_starts_with;
use function strtolower;
use function substr;

final class FormIcon113{
	public const ITEM_TYPE = "legacy113_item";

	public static function itemData(Item $item) : ?string{
		$stack = ItemMap113::toLegacy($item, markFallback: false);
		if($stack->id === 0 || ($stack->id === 339 && $item->getTypeId() !== VanillaItems::PAPER()->getTypeId())){
			return null;
		}
		return $stack->id . ":" . $stack->meta;
	}

	public static function fromImage(mixed $image) : ItemStack113{
		$data = is_array($image) ? ($image["data"] ?? null) : null;
		$type = is_array($image) ? ($image["type"] ?? null) : null;
		if(is_string($data)){
			if($type === self::ITEM_TYPE && preg_match('/\A([0-9]{1,4}):([0-9]{1,5})\z/D', $data, $parts) === 1){
				$id = (int) $parts[1];
				$meta = (int) $parts[2];
				if(ItemMap113::isKnownLegacyItem($id, $meta)){
					return new ItemStack113($id, $meta, 1);
				}
			}elseif($type === "path"){
				return self::fromAlias(self::textureItem($data));
			}
		}
		return self::fromAlias(null);
	}

	public static function fromAlias(?string $alias) : ItemStack113{
		// Some 1.1 items are missing from the base protocol's item parser or block palette.
		$legacy = match($alias){
			"lead" => [420, 0],
			"elytra" => [444, 0],
			"blue_terracotta" => [159, 11],
			default => null
		};
		if($legacy !== null){
			return new ItemStack113($legacy[0], $legacy[1], 1);
		}
		$item = $alias !== null ? StringToItemParser::getInstance()->parse($alias) : null;
		if($item !== null && !$item->isNull()){
			$stack = ItemMap113::toLegacy($item, markFallback: false);
			if($stack->id !== 339 || $item->getTypeId() === VanillaItems::PAPER()->getTypeId()){
				return $stack;
			}
		}
		return ItemMap113::toLegacy(VanillaItems::BOOK(), markFallback: false);
	}

	private static function textureItem(string $path) : ?string{
		$path = strtolower($path);
		if(preg_match('~\Atextures/(items|blocks|ui)/([a-z0-9_/-]+)(?:\.png)?\z~D', $path, $parts) !== 1){
			return null;
		}
		[, $folder, $name] = $parts;
		if($folder === "ui"){
			if(str_starts_with($name, "erase/wardrobe/")){
				return self::wardrobeItem(substr($name, 15));
			}
			return match($name){
				"arrow_left" => "arrow",
				"cancel", "realms_red_x", "trash", "trash_default" => "redstone",
				"confirm", "color_plus", "plus" => "emerald",
				"trophy", "icon_best3", "permissions_op_crown" => "gold_ingot",
				"friendsicon", "icon_multiplayer", "multiplayer_glyph_color" => "skull",
				"icon_setting", "settings_glyph_color_2x" => "redstone_repeater",
				"icon_book_writable", "book_edit_default", "language_glyph_color", "chat_send" => "book",
				"spyglass_flat", "magnifyingglass" => "compass",
				"resistance_effect", "icon_recipe_equipment" => "iron_chestplate",
				"permissions_member_star" => "nether_star",
				"absorption_heart" => "golden_apple",
				"lock" => "iron_ingot",
				"refresh_light" => "clock",
				default => null
			};
		}
		return match($name){
			"clock_item" => "clock",
			"compass_item" => "compass",
			"bow_standby", "bow_pulling_0", "bow_pulling_1", "bow_pulling_2" => "bow",
			"bucket_lava" => "lava_bucket",
			"potion_bottle_splash_heal" => "healing_splash_potion",
			"fireball" => "fire_charge",
			"bed_red" => "red_bed",
			"book_writable" => "book",
			"wood_sword" => "wooden_sword",
			"nautilus" => "prismarine_shard",
			"mace" => "diamond_axe",
			"netherite_sword" => "diamond_sword",
			"netherite_axe" => "diamond_axe",
			"netherite_chestplate" => "diamond_chestplate",
			"chest_front" => "chest",
			"hardened_clay_stained_blue" => "blue_terracotta",
			"sandstone_normal" => "sandstone",
			"tnt_side" => "tnt",
			"wool_colored_red" => "red_wool",
			default => $name
		};
	}

	private static function wardrobeItem(string $path) : ?string{
		[$folder, $name] = explode("/", $path, 2) + [1 => ""];
		if($folder === "action"){
			return match($name){
				"back" => "arrow",
				"buy", "wear" => "emerald",
				"take_off" => "redstone",
				"reset" => "clock",
				"custom_tag" => "name_tag",
				default => "book"
			};
		}
		return match($folder === "category" ? $name : $folder){
			"hat" => "leather_helmet",
			"clothing", "skin", "costume" => "leather_chestplate",
			"cape" => "elytra",
			"artifact", "gadget" => "blaze_rod",
			"kill_effect", "death_effect", "victory_effect" => "fire_charge",
			"projectile_trail" => "arrow",
			"potion_color" => "splash_potion",
			"armor_trim" => "iron_chestplate",
			"trim_material" => "gold_ingot",
			"aura", "fog", "sky" => "glowstone_dust",
			"walk_trail" => "leather_boots",
			"floor" => "red_wool",
			"pet" => "bone",
			"tag", "title" => "name_tag",
			"kill_message", "join_message", "profile_card" => "book",
			default => null
		};
	}
}
