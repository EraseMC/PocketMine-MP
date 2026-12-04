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
use function intdiv;
use function max;
use function min;
use function range;

final class InventoryState{
	public const HOTBAR_SIZE = 9;
	private ?int $openWindowId = null;
	private ?int $openWindowType = null;
	private int $remainingFuel = 0;
	private int $maxFuel = 0;
	private ?int $sentFuel = null;

	/** @return list<int> */
	public function hotbarLinks() : array{
		return range(self::HOTBAR_SIZE, self::HOTBAR_SIZE * 2 - 1);
	}

	public function matchesHotbarLink(int $hotbar, int $slot) : bool{
		return $hotbar >= 0 && $hotbar < self::HOTBAR_SIZE && $slot === $hotbar + self::HOTBAR_SIZE;
	}

	public function openWindow(int $id, int $type = 0) : void{
		$this->openWindowId = $id;
		$this->openWindowType = $type;
		$this->remainingFuel = $this->maxFuel = 0;
		$this->sentFuel = null;
	}

	public function getOpenWindowId() : ?int{
		return $this->openWindowId;
	}

	public function getOpenWindowType() : ?int{
		return $this->openWindowType;
	}

	public function updateFurnaceFuel(int $value, bool $isMaximum) : ?int{
		if($isMaximum){
			$this->maxFuel = $value;
		}else{
			$this->remainingFuel = $value;
		}
		$fuel = $this->maxFuel > 0 ? min(200, intdiv(max(0, $this->remainingFuel) * 200 + $this->maxFuel - 1, $this->maxFuel)) : 0;
		if($fuel === $this->sentFuel){
			return null;
		}
		$this->sentFuel = $fuel;
		return $fuel;
	}

	public function isOpenWindow(int $id) : bool{
		return $id === $this->openWindowId;
	}

	public function closeWindow(int $id) : void{
		if($this->isOpenWindow($id)){
			$this->openWindowId = null;
			$this->openWindowType = null;
		}
	}

	public static function isDynamicWindow(int $id) : bool{
		return $id >= ContainerSetContentPacket113::WINDOW_FIRST && $id <= ContainerSetContentPacket113::WINDOW_LAST;
	}
}
