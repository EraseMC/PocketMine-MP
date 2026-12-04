<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __  ____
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

namespace pocketmine\network\mcpe\legacy\v113\inventory;

use pocketmine\crafting\CraftingRecipe;
use pocketmine\item\Item;
use pocketmine\network\mcpe\legacy\v113\convert\ItemMap113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;

/** One or more iterations of a recipe advertised to this client. */
final readonly class ClassicCraft{
	/**
	 * @param list<Item> $ingredients
	 * @param list<Item> $results
	 */
	public function __construct(
		public CraftingRecipe $recipe,
		public int $repetitions,
		public array $ingredients,
		public array $results
	){}

	public static function key(ItemStack113 $item) : string{
		return $item->id . ":" . $item->meta;
	}

	/**
	 * @param list<Item> $items
	 * @return array<string, int>
	 */
	public static function wireCounts(array $items) : array{
		$counts = [];
		foreach($items as $item){
			$key = self::key(ItemMap113::toLegacy($item));
			$counts[$key] = ($counts[$key] ?? 0) + $item->getCount();
		}
		return $counts;
	}
}
