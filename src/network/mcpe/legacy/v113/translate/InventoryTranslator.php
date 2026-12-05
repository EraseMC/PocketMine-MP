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

namespace pocketmine\network\mcpe\legacy\v113\translate;

use pocketmine\block\inventory\BarrelInventory;
use pocketmine\network\mcpe\legacy\v113\convert\ItemMap113;
use pocketmine\network\mcpe\legacy\v113\inventory\ClassicCraft;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerClosePacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerOpenPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetContentPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetDataPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetSlotPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\CraftingEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\DropItemPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MobArmorEquipmentPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MobEquipmentPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use pocketmine\network\mcpe\legacy\v113\session\InventoryState;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\protocol\ContainerClosePacket;
use pocketmine\network\mcpe\protocol\ContainerOpenPacket;
use pocketmine\network\mcpe\protocol\ContainerSetDataPacket;
use pocketmine\network\mcpe\protocol\CreativeContentPacket;
use pocketmine\network\mcpe\protocol\InventoryContentPacket;
use pocketmine\network\mcpe\protocol\InventorySlotPacket;
use pocketmine\network\mcpe\protocol\MobArmorEquipmentPacket;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\network\mcpe\protocol\types\inventory\ContainerIds;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStackWrapper;
use pocketmine\network\mcpe\protocol\types\inventory\WindowTypes;
use pocketmine\player\Player;
use function array_values;

final class InventoryTranslator implements Translator{
	public function register(TranslatorRegistry $registry) : void{
		$registry->downgrade(InventoryContentPacket::class, self::content(...));
		$registry->downgrade(InventorySlotPacket::class, self::slot(...));
		$registry->downgrade(CreativeContentPacket::class, self::creative(...));
		$registry->downgrade(MobEquipmentPacket::class, self::equipment(...));
		$registry->downgrade(MobArmorEquipmentPacket::class, self::armor(...));
		$registry->downgrade(ContainerOpenPacket::class, self::open(...));
		$registry->downgrade(ContainerClosePacket::class, self::serverClose(...));
		$registry->downgrade(ContainerSetDataPacket::class, self::data(...));
		$registry->upgrade(ContainerClosePacket113::class, self::clientClose(...));
		$registry->upgrade(ContainerSetSlotPacket113::class, self::setSlot(...));
		$registry->upgrade(MobEquipmentPacket113::class, self::selectHotbar(...));
		$registry->upgrade(DropItemPacket113::class, static function(DropItemPacket113 $packet, Legacy113Session $session) : array{
			$session->getClassicInventory()->drop($packet);
			return [];
		});
		$registry->upgrade(CraftingEventPacket113::class, static function(CraftingEventPacket113 $packet, Legacy113Session $session) : array{
			$session->getClassicInventory()->craft($packet);
			return [];
		});
	}

	/** @return list<ContainerOpenPacket113> */
	private static function open(ContainerOpenPacket $packet, Legacy113Session $session) : array{
		$id = $packet->windowId;
		if(!InventoryState::isDynamicWindow($id)){
			return [];
		}
		$classic = $session->getClassicInventory();
		$classic->getReconciler()->reset();
		$manager = $session->getSession()->getInvManager();
		$inventory = $manager?->locateWindowAndSlot($id, 0)[0] ?? null;
		$type = match($packet->windowType){
			WindowTypes::CONTAINER => $inventory instanceof BarrelInventory ? null : ContainerOpenPacket113::TYPE_CONTAINER,
			WindowTypes::WORKBENCH => ContainerOpenPacket113::TYPE_WORKBENCH,
			WindowTypes::FURNACE => ContainerOpenPacket113::TYPE_FURNACE,
			WindowTypes::ENCHANTMENT => ContainerOpenPacket113::TYPE_ENCHANTMENT,
			WindowTypes::BREWING_STAND => ContainerOpenPacket113::TYPE_BREWING_STAND,
			WindowTypes::ANVIL => ContainerOpenPacket113::TYPE_ANVIL,
			WindowTypes::DISPENSER => ContainerOpenPacket113::TYPE_DISPENSER,
			WindowTypes::DROPPER => ContainerOpenPacket113::TYPE_DROPPER,
			WindowTypes::HOPPER => ContainerOpenPacket113::TYPE_HOPPER,
			default => null
		};
		if($type === null){
			if($manager?->getCurrentWindowId() === $id && $inventory !== null){
				$session->getSession()->getLogger()->debug("Cannot open 1.1 window $id of type $packet->windowType (" . $inventory::class . ")");
				$classic->rejectWindow($id, $inventory);
			}
			return [];
		}
		$session->getInventoryState()->openWindow($id, $type);
		return [ContainerOpenPacket113::create($id, $type, $packet->blockPosition, $packet->actorUniqueId)];
	}

	/** @return list<ContainerSetDataPacket113> */
	private static function data(ContainerSetDataPacket $packet, Legacy113Session $session) : array{
		$state = $session->getInventoryState();
		if(!$state->isOpenWindow($packet->windowId)){
			return [];
		}
		$property = $packet->property;
		$value = $packet->value;
		switch($state->getOpenWindowType()){
			case ContainerOpenPacket113::TYPE_FURNACE:
				if($property === ContainerSetDataPacket::PROPERTY_FURNACE_SMELT_PROGRESS){
					break;
				}
				if($property !== ContainerSetDataPacket::PROPERTY_FURNACE_REMAINING_FUEL_TIME &&
					$property !== ContainerSetDataPacket::PROPERTY_FURNACE_MAX_FUEL_TIME){
					return [];
				}
				$value = $state->updateFurnaceFuel($value, $property === ContainerSetDataPacket::PROPERTY_FURNACE_MAX_FUEL_TIME);
				if($value === null){
					return [];
				}
				$property = 1;
				break;
			case ContainerOpenPacket113::TYPE_BREWING_STAND:
				if($property !== ContainerSetDataPacket::PROPERTY_BREWING_STAND_BREW_TIME){
					return [];
				}
				break;
			default:
				return [];
		}
		return [ContainerSetDataPacket113::create($packet->windowId, $property, $value)];
	}

	/** @return list<ContainerClosePacket113> */
	private static function serverClose(ContainerClosePacket $packet, Legacy113Session $session) : array{
		$state = $session->getInventoryState();
		if(!$state->isOpenWindow($packet->windowId)){
			return [];
		}
		$session->getClassicInventory()->getReconciler()->reset();
		$state->closeWindow($packet->windowId);
		// Acks are forwarded too: like the 1.1-era servers (ContainerInventory::onClose), the 1.1 client expects the
		// server to answer its own close. Without the answer it keeps the HUD hidden after the window is gone.
		return [ContainerClosePacket113::create($packet->windowId)];
	}

	/** @return list<ContainerClosePacket> */
	private static function clientClose(ContainerClosePacket113 $packet, Legacy113Session $session) : array{
		$state = $session->getInventoryState();
		$id = $packet->windowId;
		if($id === 0xff){
			$openId = $state->getOpenWindowId();
			if($openId === null){
				$session->getClassicInventory()->close();
				return [];
			}
			if($state->getOpenWindowType() !== ContainerOpenPacket113::TYPE_WORKBENCH){
				return [];
			}
			$id = $openId;
		}
		if(!InventoryState::isDynamicWindow($id) ||
			$session->getSession()->getInvManager()?->getCurrentWindowId() !== $id){
			return [];
		}
		$session->getClassicInventory()->close();
		return [ContainerClosePacket::create($id, WindowTypes::CONTAINER, false)];
	}

	private static function window(int $id, InventoryState $state) : ?int{
		return match($id){
			ContainerIds::INVENTORY => ContainerSetContentPacket113::WINDOW_INVENTORY,
			ContainerIds::ARMOR => ContainerSetContentPacket113::WINDOW_ARMOR,
			ContainerIds::OFFHAND => ContainerSetContentPacket113::WINDOW_OFFHAND,
			default => $state->isOpenWindow($id) ? $id : null
		};
	}

	/** @return list<ContainerSetContentPacket113> */
	private static function content(InventoryContentPacket $packet, Legacy113Session $session) : array{
		$state = $session->getInventoryState();
		$window = self::window($packet->windowId, $state);
		if($window === null){
			return [];
		}
		$slots = [];
		$inventory = $session->getClassicInventory()->locate($window, 0);
		foreach(array_values($packet->items) as $index => $item){
			if($window === ContainerSetContentPacket113::WINDOW_ARMOR && $index >= 4){
				break;
			}
			$source = $inventory !== null && $inventory->slotExists($index) ? $inventory->getItem($index) : null;
			$slots[] = ItemMap113::fromServerPacket($item->getItemStack(), $source);
		}
		$hotbar = [];
		if($window === ContainerSetContentPacket113::WINDOW_INVENTORY){
			for($i = 0; $i < InventoryState::HOTBAR_SIZE; ++$i){
				$slots[] = new ItemStack113(0);
			}
			$hotbar = $state->hotbarLinks();
		}
		return [ContainerSetContentPacket113::create($window, $session->getSession()->getPlayer()?->getId() ?? 0, $slots, $hotbar)];
	}

	/** @return list<ContainerSetSlotPacket113> */
	private static function slot(InventorySlotPacket $packet, Legacy113Session $session) : array{
		$state = $session->getInventoryState();
		$window = self::window($packet->windowId, $state);
		$slot = $packet->inventorySlot;
		$classic = $session->getClassicInventory();
		if($packet->windowId === ContainerIds::UI){
			$manager = $session->getSession()->getInvManager();
			$located = $manager?->locateWindowAndSlot(ContainerIds::UI, $slot);
			if($located === null || ($window = $manager->getWindowId($located[0])) === null || !$state->isOpenWindow($window)){
				return [];
			}
			$slot = $located[1];
		}
		if($window === null || ($window === ContainerSetContentPacket113::WINDOW_ARMOR && $slot >= 4)){
			return [];
		}
		$source = $classic->locate($window, $slot)?->getItem($slot);
		return [ContainerSetSlotPacket113::create(
			$window, $slot, 0, ItemMap113::fromServerPacket($packet->item->getItemStack(), $source), 0
		)];
	}

	/** @return list<ContainerSetContentPacket113> */
	private static function creative(CreativeContentPacket $packet, Legacy113Session $session) : array{
		$network = $session->getSession();
		$player = $network->getPlayer();
		if($player === null){
			return [];
		}
		$slots = $catalog = [];
		if($player->isCreative(true) && !$player->isSpectator()){
			foreach($packet->getItems() as $entry){
				$core = $player->getCreativeInventory()->getItem($entry->getEntryId());
				if($core === null || !$network->getTypeConverter()->coreItemStackToNet($core)->equals($entry->getItem())){
					continue;
				}
				$item = ItemMap113::toExactLegacy($core);
				if($item !== null){
					$key = ClassicCraft::key($item);
					$slots[$key] ??= $item;
					$catalog[$key] ??= $core;
				}
			}
		}
		$session->getClassicInventory()->getReconciler()->setCatalog($catalog);
		return [ContainerSetContentPacket113::create(ContainerSetContentPacket113::WINDOW_CREATIVE, $player->getId(), array_values($slots), [])];
	}

	private static function equipmentPlayer(Legacy113Session $session, int $actorId) : ?Player{
		$player = $session->getSession()->getPlayer();
		if($player === null || $player->getId() === $actorId){
			return $player;
		}
		$actor = $player->getWorld()->getEntity($actorId);
		return $actor instanceof Player ? $actor : null;
	}

	/** @return list<MobArmorEquipmentPacket113> */
	private static function armor(MobArmorEquipmentPacket $packet, Legacy113Session $session) : array{
		$inventory = self::equipmentPlayer($session, $packet->actorRuntimeId)?->getArmorInventory();
		return [MobArmorEquipmentPacket113::create(
			$packet->actorRuntimeId,
			ItemMap113::fromServerPacket($packet->head->getItemStack(), $inventory?->getHelmet()),
			ItemMap113::fromServerPacket($packet->chest->getItemStack(), $inventory?->getChestplate()),
			ItemMap113::fromServerPacket($packet->legs->getItemStack(), $inventory?->getLeggings()),
			ItemMap113::fromServerPacket($packet->feet->getItemStack(), $inventory?->getBoots())
		)];
	}

	/** @return list<MobEquipmentPacket113> */
	private static function equipment(MobEquipmentPacket $packet, Legacy113Session $session) : array{
		$window = self::window($packet->windowId, $session->getInventoryState());
		if($window !== ContainerSetContentPacket113::WINDOW_INVENTORY && $window !== ContainerSetContentPacket113::WINDOW_OFFHAND){
			return [];
		}
		$player = self::equipmentPlayer($session, $packet->actorRuntimeId);
		$inventory = $window === ContainerSetContentPacket113::WINDOW_OFFHAND ? $player?->getOffHandInventory() : $player?->getInventory();
		$slot = $window === ContainerSetContentPacket113::WINDOW_OFFHAND ? 0 : $packet->inventorySlot;
		$source = $inventory !== null && $inventory->slotExists($slot) ? $inventory->getItem($slot) : null;
		return [MobEquipmentPacket113::create(
			$packet->actorRuntimeId, ItemMap113::fromServerPacket($packet->item->getItemStack(), $source),
			$packet->inventorySlot, $packet->hotbarSlot, $window
		)];
	}

	/** @return list<MobEquipmentPacket> */
	private static function selectHotbar(MobEquipmentPacket113 $packet, Legacy113Session $session) : array{
		$network = $session->getSession();
		$player = $network->getPlayer();
		if($player === null || $packet->windowId !== ContainerSetContentPacket113::WINDOW_INVENTORY){
			return [];
		}
		$inventory = $player->getInventory();
		$slot = $packet->hotbarSlot;
		if(!$inventory->isHotbarSlot($slot)){
			self::sendHotbarLinks($session, $player);
			return [];
		}
		$item = $inventory->getItem($slot);
		$wire = ItemMap113::toLegacy($item);
		if(!$session->getInventoryState()->matchesHotbarLink($slot, $packet->inventorySlot) &&
			!($packet->item->id === 0 && ($packet->inventorySlot === 0xff || $packet->inventorySlot === 0))){
			self::sendHotbarLinks($session, $player);
			return [];
		}
		if($slot === $inventory->getHeldItemIndex()){
			return [];
		}
		// The selection itself never waits: a slot with a classic change in progress (a throw the client already
		// counted down, an echo after a kit) must still become the held slot, or the next throw uses the old item.
		// Only its contents are left alone until the change resolves.
		$pending = $session->getClassicInventory()->getReconciler()->isPending($packet->windowId, $slot);
		if(!$pending && ($packet->item->id !== $wire->id || $packet->item->meta !== $wire->meta || $packet->item->count !== $wire->count)){
			$session->sendPacket113(ContainerSetSlotPacket113::create($packet->windowId, $slot, 0, $wire, 0));
		}
		$stack = $network->getTypeConverter()->coreItemStackToNet($item);
		return [MobEquipmentPacket::create($player->getId(), ItemStackWrapper::legacy($stack), $slot, $slot, ContainerIds::INVENTORY)];
	}

	/** @return list<never> */
	private static function setSlot(ContainerSetSlotPacket113 $packet, Legacy113Session $session) : array{
		if($packet->windowId === ContainerSetContentPacket113::WINDOW_HOTBAR){
			$player = $session->getSession()->getPlayer();
			if($player !== null && !$session->getInventoryState()->matchesHotbarLink($packet->hotbarSlot, $packet->slot)){
				self::sendHotbarLinks($session, $player);
			}
		}else{
			$session->getClassicInventory()->setSlot($packet);
		}
		return [];
	}

	private static function sendHotbarLinks(Legacy113Session $session, Player $player) : void{
		foreach($session->getInventoryState()->hotbarLinks() as $hotbar => $slot){
			$session->sendPacket113(ContainerSetSlotPacket113::create(
				ContainerSetContentPacket113::WINDOW_HOTBAR, $slot, $hotbar, ItemMap113::toLegacy($player->getInventory()->getItem($hotbar)), 0
			));
		}
	}
}
