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

namespace pocketmine\network\mcpe\legacy\v113\session;

use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetContentPacket113;
use function range;

final class InventoryState{
	public const HOTBAR_SIZE = 9;
	private ?int $openWindowId = null;

	/** @return list<int> */
	public function hotbarLinks() : array{
		return range(self::HOTBAR_SIZE, self::HOTBAR_SIZE * 2 - 1);
	}

	public function matchesHotbarLink(int $hotbar, int $slot) : bool{
		return $slot === $hotbar + self::HOTBAR_SIZE;
	}

	public function openWindow(int $id) : void{
		$this->openWindowId = $id;
	}

	public function isOpenWindow(int $id) : bool{
		return $id === $this->openWindowId;
	}

	public function closeWindow(int $id) : void{
		if($this->isOpenWindow($id)){
			$this->openWindowId = null;
		}
	}

	public static function isDynamicWindow(int $id) : bool{
		return $id >= ContainerSetContentPacket113::WINDOW_FIRST && $id <= ContainerSetContentPacket113::WINDOW_LAST;
	}
}
