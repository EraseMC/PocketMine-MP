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

use pocketmine\item\Item;

/**
 * @phpstan-type SlotChanges array<int, array<int, array{Item, Item}>>
 */
final readonly class ClassicInventoryTransaction{
	/**
	 * @phpstan-param SlotChanges $slots
	 * @param list<Item> $creates
	 * @param list<Item> $deletes
	 */
	public function __construct(
		public array $slots,
		public ?Item $drop,
		public array $creates,
		public array $deletes,
		public ?ClassicCraft $craft
	){}
}
