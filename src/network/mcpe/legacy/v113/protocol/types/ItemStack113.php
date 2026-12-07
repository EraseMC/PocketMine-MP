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

namespace pocketmine\network\mcpe\legacy\v113\protocol\types;

final class ItemStack113{
	/** @var list<string> */
	public private(set) array $canPlaceOn = [];
	/** @var list<string> */
	public private(set) array $canDestroy = [];

	public function __construct(
		public readonly int $id,
		public readonly int $meta = 0,
		public readonly int $count = 0,
		public readonly string $nbt = ""
	){}

	/**
	 * @param list<string> $canPlaceOn
	 * @param list<string> $canDestroy
	 */
	public static function fromWire(int $id, int $meta, int $count, string $nbt, array $canPlaceOn, array $canDestroy) : self{
		$item = new self($id, $meta, $count, $nbt);
		$item->canPlaceOn = $canPlaceOn;
		$item->canDestroy = $canDestroy;
		return $item;
	}
}
