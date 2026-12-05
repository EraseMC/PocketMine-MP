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
use pocketmine\item\VanillaItems;
use pocketmine\network\mcpe\legacy\v113\convert\ItemMap113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetContentPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use function count;
use function min;

/**
 * The client describes its slots, but only the server provides item identities and quantities to spend.
 * @phpstan-import-type SlotChanges from ClassicInventoryTransaction
 * @phpstan-type PendingSlots array<int, array<int, array{Item, ItemStack113}>>
 */
final class ClassicInventoryReconciler{
	private const CURSOR_TIMEOUT = 30.0;
	private const UNMATCHED_TIMEOUT = 1.0;
	private const CREATIVE_CREATE_DELAY = 2.0;
	private const MAX_ACTIONS = 50;

	/** @phpstan-var PendingSlots */
	private array $slots = [];
	private ?ItemStack113 $drop = null;
	private ?ClassicCraft $craft = null;
	private ?float $deadline = null;
	private float $lastChange = 0.0;
	private bool $unmatched = false;
	private bool $creative = false;
	private bool $creativeAttempted = false;
	/** @var array<string, Item> */
	private array $catalog = [];

	/**
	 * @param \Closure(int, int): ?Item $read
	 * @param \Closure(int, int, Item): void $sync
	 * @param \Closure(ClassicInventoryTransaction): bool $submit
	 */
	public function __construct(
		private \Closure $read,
		private \Closure $sync,
		private \Closure $submit
	){}

	/** @param array<string, Item> $catalog */
	public function setCatalog(array $catalog) : void{
		$this->catalog = $catalog;
	}

	public function setCreative(bool $creative) : void{
		if($this->creative !== $creative){
			$this->reset();
			$this->creative = $creative;
		}
	}

	public function setSlot(int $window, int $slot, ItemStack113 $item, float $now) : void{
		$this->tick($now);
		$actual = ($this->read)($window, $slot);
		if($actual === null){
			$this->reset();
			return;
		}
		if(!isset($this->slots[$window][$slot]) && self::sameWireStack($item, ItemMap113::toLegacy($actual))){
			return;
		}
		$this->slots[$window][$slot] = [$this->slots[$window][$slot][0] ?? $actual, $item];
		if($item->id !== 0 && ($item->count < 1 || $item->count > 64)){
			$this->reset();
			return;
		}
		$this->changed($now);
	}

	public function drop(ItemStack113 $item, float $now) : void{
		$this->tick($now);
		if($this->drop !== null || $item->id === 0 || $item->count < 1 || $item->count > 64){
			$this->reset();
			return;
		}
		$this->drop = $item;
		$this->changed($now);
	}

	public function craft(ClassicCraft $craft, float $now) : void{
		$this->tick($now);
		if($this->craft !== null || $this->drop !== null){
			$this->reset();
			return;
		}
		$this->craft = $craft;
		$this->changed($now);
	}

	public function isPending(int $window, int $slot) : bool{
		return isset($this->slots[$window][$slot]);
	}

	/** @return array<string, int> */
	public function pendingIngredientCounts() : array{
		$counts = [];
		foreach($this->slots as $entries){
			foreach($entries as [$old, $next]){
				foreach([[ItemMap113::toLegacy($old), 1], [$next, -1]] as [$stack, $sign]){
					if($stack->id > 0){
						$key = ClassicCraft::key($stack);
						$counts[$key] = ($counts[$key] ?? 0) + $sign * $stack->count;
					}
				}
			}
		}
		return $counts;
	}

	public function close() : void{
		$this->reconcile(creativeSettlement: true);
		$this->reset();
	}

	public function tick(float $now) : void{
		if($this->deadline === null){
			return;
		}
		if($now >= $this->deadline || ($this->unmatched && $now - $this->lastChange >= self::UNMATCHED_TIMEOUT)){
			$this->reset();
		}elseif($this->creative && !$this->creativeAttempted && $now - $this->lastChange >= self::CREATIVE_CREATE_DELAY){
			$this->creativeAttempted = true;
			$this->reconcile(creativeSettlement: true, allowDelete: false);
		}
	}

	public function reset() : void{
		$slots = $this->slots;
		$this->clear();
		$this->resync($slots);
	}

	private function clear() : void{
		$this->slots = [];
		$this->drop = null;
		$this->craft = null;
		$this->deadline = null;
		$this->unmatched = false;
	}

	/** @phpstan-param PendingSlots $slots */
	private function resync(array $slots) : void{
		foreach($slots as $window => $entries){
			foreach($entries as $slot => $_){
				$item = ($this->read)($window, $slot);
				if($item !== null){
					($this->sync)($window, $slot, $item);
				}
			}
		}
	}

	private function changed(float $now) : void{
		$this->deadline ??= $now + self::CURSOR_TIMEOUT;
		$this->lastChange = $now;
		$this->creativeAttempted = false;
		$this->reconcile();
	}

	private static function sameWireStack(ItemStack113 $a, ItemStack113 $b) : bool{
		return $a->id === $b->id && ($a->id === 0 || ($a->meta === $b->meta && $a->count === $b->count));
	}

	/** @param array<string, list<Item>> $sources */
	private static function addSource(array &$sources, Item $item) : void{
		if(!$item->isNull()){
			$wire = ItemMap113::toLegacy($item);
			if($wire->id !== 0){
				$key = ClassicCraft::key($wire);
				foreach($sources[$key] ?? [] as $candidate){
					if($candidate->equals($item)){
						return;
					}
				}
				$sources[$key][] = $item;
			}
		}
	}

	/**
	 * @param array<string, list<Item>> $sources
	 * @param array<string, Item> $catalog
	 */
	private static function resolve(ItemStack113 $wire, ?Item $old, array $sources, array $catalog) : ?Item{
		if($wire->id === 0){
			return VanillaItems::AIR();
		}
		$key = ClassicCraft::key($wire);
		$choices = $sources[$key] ?? [];
		$item = $old !== null && !$old->isNull() && ClassicCraft::key(ItemMap113::toLegacy($old)) === $key ?
			$old : (count($choices) === 1 ? $choices[0] : ($choices === [] ? ($catalog[$key] ?? null) : null));
		return $item !== null ? (clone $item)->setCount($wire->count) : null;
	}

	/** @param list<array{Item, int}> $balance */
	private static function addBalance(array &$balance, Item $item, int $amount) : void{
		if($item->isNull()){
			return;
		}
		foreach($balance as $index => $entry){
			if($entry[0]->equals($item)){
				$balance[$index][1] += $amount;
				return;
			}
		}
		$balance[] = [$item, $amount];
	}

	private function reconcile(bool $creativeSettlement = false, bool $allowDelete = true) : void{
		$this->unmatched = false;
		$sources = [];
		$numSlots = 0;
		$canUseCatalog = $this->creative && $this->craft === null && $this->drop === null;
		foreach($this->slots as $window => $entries){
			$numSlots += count($entries);
			$canUseCatalog = $canUseCatalog && $window === ContainerSetContentPacket113::WINDOW_INVENTORY;
			foreach($entries as $slot => [$old, $_]){
				if(($this->read)($window, $slot)?->equalsExact($old) !== true){
					$this->reset();
					return;
				}
				self::addSource($sources, $old);
			}
		}
		if($numSlots > self::MAX_ACTIONS){
			$this->reset();
			return;
		}
		foreach($this->craft->results ?? [] as $output){
			self::addSource($sources, $output);
		}
		$balance = [];
		$changes = [];
		foreach($this->slots as $window => $entries){
			foreach($entries as $slot => [$old, $wire]){
				$new = self::sameWireStack($wire, ItemMap113::toLegacy($old)) ? $old :
					self::resolve($wire, $old, $sources, $canUseCatalog ? $this->catalog : []);
				if($new === null){
					// The destination can arrive before the source, or before CraftingEvent.
					$this->unmatched = true;
					return;
				}
				if(!$new->equalsExact($old)){
					if($new->getCount() > $new->getMaxStackSize()){
						$this->reset();
						return;
					}
					$changes[$window][$slot] = [$old, $new];
					self::addBalance($balance, $old, $old->getCount());
					self::addBalance($balance, $new, -$new->getCount());
				}
			}
		}
		$drop = null;
		if($this->drop !== null){
			$drop = self::resolve($this->drop, null, $sources, []);
			if($drop === null){
				$this->unmatched = true;
				return;
			}
			if($drop->getCount() > $drop->getMaxStackSize()){
				$this->reset();
				return;
			}
			self::addBalance($balance, $drop, -$drop->getCount());
		}
		foreach($this->craft->results ?? [] as $output){
			self::addBalance($balance, $output, $output->getCount());
		}
		$consumed = [];
		foreach($this->craft->ingredients ?? [] as $input){
			$needed = $input->getCount();
			foreach($balance as $index => [$item, $amount]){
				if($amount <= 0 || !$input->equals($item, true, $input->hasNamedTag())){
					continue;
				}
				$take = min($needed, $amount);
				$balance[$index][1] -= $take;
				$needed -= $take;
				$consumed[] = (clone $item)->setCount($take);
				if($needed === 0){
					break;
				}
			}
			if($needed !== 0){
				return;
			}
		}

		$creates = $deletes = $residual = [];
		foreach($balance as [$item, $amount]){
			if($amount === 0){
				continue;
			}
			if($this->craft !== null && $amount > 0){
				if(!$this->keepCraftingRemainder($changes, $residual, $item, $amount)){
					return;
				}
			}elseif($canUseCatalog && $creativeSettlement){
				if($amount < 0 && isset($this->catalog[ClassicCraft::key(ItemMap113::toLegacy($item))]) &&
					$this->catalog[ClassicCraft::key(ItemMap113::toLegacy($item))]->equals($item)){
					for($left = -$amount; $left > 0; $left -= $size){
						$size = min($left, $item->getMaxStackSize());
						$creates[] = (clone $item)->setCount($size);
					}
				}elseif($amount > 0 && $allowDelete){
					$deletes[] = (clone $item)->setCount($amount);
				}else{
					return;
				}
			}else{
				return;
			}
		}
		$actionCount = count($creates) + count($deletes) + ($drop !== null ? 1 : 0) +
			($this->craft !== null ? count($consumed) + count($this->craft->results) : 0);
		foreach($changes as $entries){
			$actionCount += count($entries);
		}
		if($actionCount > self::MAX_ACTIONS){
			$this->reset();
			return;
		}

		$slots = $this->slots;
		$deadline = $this->deadline;
		$craft = $this->craft !== null ? new ClassicCraft($this->craft->recipe, $this->craft->repetitions, $consumed, $this->craft->results) : null;
		$transaction = new ClassicInventoryTransaction($changes, $drop, $creates, $deletes, $craft);
		$this->clear();
		if($changes !== [] && !($this->submit)($transaction)){
			$this->resync($slots);
		}elseif($residual !== []){
			$this->slots = $residual;
			$this->deadline = $deadline;
		}
	}

	/**
	 * Ingredients can still be on the grid after a click. Keep the unspent part in its original server
	 * slots, and carry the client's view forward with a new snapshot of those slots.
	 *
	 * @phpstan-param SlotChanges $changes
	 * @phpstan-param PendingSlots $residual
	 */
	private function keepCraftingRemainder(array &$changes, array &$residual, Item $kind, int $amount) : bool{
		foreach($changes as $window => $entries){
			foreach($entries as $slot => [$old, $new]){
				if(!$old->equals($kind) || (!$new->isNull() && !$new->equals($kind))){
					continue;
				}
				$keep = min($amount, $old->getCount() - $new->getCount());
				if($keep <= 0){
					continue;
				}
				$new = (clone $old)->setCount($new->getCount() + $keep);
				$changes[$window][$slot] = [$old, $new];
				$residual[$window][$slot] = [$new, $this->slots[$window][$slot][1]];
				$amount -= $keep;
				if($amount === 0){
					return true;
				}
			}
		}
		return false;
	}
}
