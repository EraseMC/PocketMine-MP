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

use pocketmine\block\inventory\CraftingTableInventory;
use pocketmine\inventory\Inventory;
use pocketmine\inventory\transaction\CraftingTransaction;
use pocketmine\inventory\transaction\InventoryTransaction;
use pocketmine\inventory\transaction\TransactionException;
use pocketmine\inventory\transaction\action\CreateItemAction;
use pocketmine\inventory\transaction\action\DestroyItemAction;
use pocketmine\inventory\transaction\action\DropItemAction;
use pocketmine\inventory\transaction\action\SlotChangeAction;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\network\FilterNoisyPacketException;
use pocketmine\network\PacketHandlingException;
use pocketmine\network\mcpe\convert\TypeConversionException;
use pocketmine\network\mcpe\handler\InGamePacketHandler;
use pocketmine\network\mcpe\legacy\v113\convert\ItemMap113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetContentPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetSlotPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\CraftingEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\DropItemPacket113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\protocol\InventoryTransactionPacket;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStackWrapper;
use pocketmine\network\mcpe\protocol\types\inventory\NetworkInventoryAction;
use pocketmine\network\mcpe\protocol\types\inventory\NormalTransactionData;
use pocketmine\player\Player;
use function hrtime;

final class ClassicInventoryBridge{
	private ClassicInventoryReconciler $reconciler;
	private ?CraftingCatalog113 $crafting = null;
	/** @var array{int, Inventory}|null */
	private ?array $rejectedWindow = null;

	public function __construct(private Legacy113Session $session){
		$this->reconciler = new ClassicInventoryReconciler($this->read(...), $this->sync(...), $this->submit(...));
	}

	public function getReconciler() : ClassicInventoryReconciler{
		return $this->reconciler;
	}

	public function sendCraftingData() : void{
		$player = $this->session->getSession()->getPlayer();
		if($player !== null && $this->crafting === null){
			$this->crafting = CraftingCatalog113::get($player->getServer()->getCraftingManager());
			$this->session->sendRaw($this->crafting->encoded());
			ClassicInventoryTicker::register($player->getServer()->getNetwork(), $this->session);
		}
	}

	public function rejectWindow(int $id, Inventory $inventory) : void{
		$this->rejectedWindow = [$id, $inventory];
	}

	public function tick() : void{
		$network = $this->session->getSession();
		if($this->rejectedWindow !== null){
			[$id, $inventory] = $this->rejectedWindow;
			$this->rejectedWindow = null;
			$manager = $network->getInvManager();
			if($manager?->getCurrentWindowId() === $id){
				$player = $network->getPlayer();
				if($player?->getCurrentWindow() === $inventory){
					$player->removeCurrentWindow();
					$manager->onClientRemoveWindow($id);
				}elseif($manager->getWindowId($inventory) === null){
					$manager->onClientRemoveWindow($id);
				}
			}
		}
		if($this->activePlayer() !== null){
			$this->reconciler->tick(self::now());
		}else{
			$this->reconciler->reset();
		}
	}

	public function setSlot(ContainerSetSlotPacket113 $packet) : void{
		if($this->activePlayer() !== null){
			$this->reconciler->setSlot($packet->windowId, $packet->slot, $packet->item, self::now());
		}
	}

	public function drop(DropItemPacket113 $packet) : void{
		if($this->activePlayer() !== null){
			if($packet->type === 0){
				$this->reconciler->drop($packet->item, self::now());
			}else{
				$this->reconciler->reset();
			}
		}
	}

	public function craft(CraftingEventPacket113 $packet) : void{
		$player = $this->activePlayer();
		if($player === null){
			return;
		}
		$window = $this->session->getInventoryState();
		// 1.1.5 may report the player inventory ID while crafting at a workbench.
		$atWorkbench = $player->getCurrentWindow() instanceof CraftingTableInventory &&
			$window->getOpenWindowId() !== null &&
			($window->isOpenWindow($packet->windowId) || $packet->windowId === ContainerSetContentPacket113::WINDOW_INVENTORY);
		$grid = $atWorkbench ? 3 :
			($player->getCurrentWindow() === null && $packet->windowId === ContainerSetContentPacket113::WINDOW_INVENTORY ? 2 : 0);
		$craft = $grid !== 0 ? $this->crafting?->resolve($packet, $grid, $this->reconciler->pendingIngredientCounts()) : null;
		if($craft === null){
			$this->reconciler->reset();
		}else{
			$this->reconciler->craft($craft, self::now());
		}
	}

	public function close() : void{
		if($this->activePlayer() !== null){
			$this->reconciler->close();
		}
	}

	private function activePlayer() : ?Player{
		$network = $this->session->getSession();
		$player = $network->getPlayer();
		if(!$network->getHandler() instanceof InGamePacketHandler || $player === null || !$player->isAlive() || $player->isSpectator()){
			return null;
		}
		$this->reconciler->setCreative($player->isCreative(true) && $this->session->getInventoryState()->getOpenWindowId() === null);
		return $player;
	}

	private static function now() : float{
		return (float) hrtime(true) / 1_000_000_000;
	}

	public function locate(int $window, int $slot) : ?Inventory{
		if($window !== ContainerSetContentPacket113::WINDOW_INVENTORY &&
			$window !== ContainerSetContentPacket113::WINDOW_OFFHAND &&
			$window !== ContainerSetContentPacket113::WINDOW_ARMOR &&
			!$this->session->getInventoryState()->isOpenWindow($window)){
			return null;
		}
		$located = $this->session->getSession()->getInvManager()?->locateWindowAndSlot($window, $slot);
		return $located !== null ? $located[0] : null;
	}

	private function read(int $window, int $slot) : ?Item{
		return $this->locate($window, $slot)?->getItem($slot);
	}

	private function sync(int $window, int $slot, Item $item) : void{
		$this->session->sendPacket113(ContainerSetSlotPacket113::create($window, $slot, 0, ItemMap113::toLegacy($item), 0));
	}

	private function submit(ClassicInventoryTransaction $transaction) : bool{
		$network = $this->session->getSession();
		$player = $network->getPlayer();
		$manager = $network->getInvManager();
		if($player === null || $manager === null || !$network->getHandler() instanceof InGamePacketHandler){
			return false;
		}
		$converter = $network->getTypeConverter();
		$native = [];
		$actions = [];
		$roundTrips = true;
		$air = VanillaItems::AIR();
		$encode = static function(int $source, ?int $window, int $slot, Item $old, Item $new) use ($converter, &$actions, &$roundTrips) : void{
			$oldNet = $converter->coreItemStackToNet($old);
			$newNet = $converter->coreItemStackToNet($new);
			try{
				$roundTrips = $roundTrips && $converter->netItemStackToCore($oldNet)->equalsExact($old) &&
					$converter->netItemStackToCore($newNet)->equalsExact($new);
			}catch(TypeConversionException){
				$roundTrips = false;
			}
			$action = new NetworkInventoryAction();
			$action->sourceType = $source;
			$action->sourceFlags = $source === NetworkInventoryAction::SOURCE_WORLD ? 0 : null;
			$action->windowId = $window;
			$action->inventorySlot = $slot;
			$action->oldItem = ItemStackWrapper::legacy($oldNet);
			$action->newItem = ItemStackWrapper::legacy($newNet);
			$actions[] = $action;
		};
		foreach($transaction->slots as $window => $slots){
			foreach($slots as $slot => [$old, $new]){
				$inventory = $this->locate($window, $slot);
				if($inventory === null){
					return false;
				}
				$native[] = new SlotChangeAction($inventory, $slot, $old, $new);
				$encode(NetworkInventoryAction::SOURCE_CONTAINER, $window, $slot, $old, $new);
			}
		}
		if($transaction->drop !== null){
			$native[] = new DropItemAction($transaction->drop);
			$encode(NetworkInventoryAction::SOURCE_WORLD, null, NetworkInventoryAction::ACTION_MAGIC_SLOT_DROP_ITEM, $air, $transaction->drop);
		}
		foreach($transaction->creates as $item){
			$native[] = new CreateItemAction($item);
			$encode(NetworkInventoryAction::SOURCE_CREATIVE, null, NetworkInventoryAction::ACTION_MAGIC_SLOT_CREATIVE_CREATE_ITEM, $item, $air);
		}
		foreach($transaction->deletes as $item){
			$native[] = new DestroyItemAction($item);
			$encode(NetworkInventoryAction::SOURCE_CREATIVE, null, NetworkInventoryAction::ACTION_MAGIC_SLOT_CREATIVE_DELETE_ITEM, $air, $item);
		}
		$craft = $transaction->craft;
		if($craft !== null){
			foreach($craft->ingredients as $slot => $item){
				$encode(NetworkInventoryAction::SOURCE_TODO, NetworkInventoryAction::SOURCE_TYPE_CRAFTING_USE_INGREDIENT, $slot, $item, $air);
			}
			foreach($craft->results as $slot => $item){
				$encode(NetworkInventoryAction::SOURCE_TODO, NetworkInventoryAction::SOURCE_TYPE_CRAFTING_RESULT, $slot, $item, $air);
			}
		}

		if($roundTrips){
			try{
				$network->handleUpgradedPacket(InventoryTransactionPacket::create(0, null, NormalTransactionData::new($actions)));
			}catch(PacketHandlingException | FilterNoisyPacketException){
				return false;
			}
		}else{
			// A 407 stack can lose the identity or NBT of a core item. Pass the original actions to
			// the same core transaction validator and inventory events in that case.
			$core = $craft === null ? new InventoryTransaction($player, $native) :
				new CraftingTransaction($player, $player->getServer()->getCraftingManager(), $native, $craft->recipe, $craft->repetitions);
			$player->setUsingItem(false);
			$manager->addTransactionPredictedSlotChanges($core);
			try{
				$core->execute();
			}catch(TransactionException $e){
				$network->getLogger()->debug("Rejected 1.1 inventory transaction: " . $e->getMessage());
				return false;
			}finally{
				$manager->syncMismatchedPredictedSlotChanges();
			}
		}
		foreach($transaction->slots as $window => $slots){
			foreach($slots as $slot => [,$new]){
				if($this->read($window, $slot)?->equalsExact($new) !== true){
					return false;
				}
			}
		}
		return true;
	}
}
