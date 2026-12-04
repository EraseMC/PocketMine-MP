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

namespace pocketmine\network\mcpe\legacy\v113\translate;

use pocketmine\network\mcpe\legacy\v113\convert\ItemMap113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerClosePacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerOpenPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetContentPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetSlotPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MobArmorEquipmentPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MobEquipmentPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use pocketmine\network\mcpe\legacy\v113\session\InventoryState;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\protocol\ContainerClosePacket;
use pocketmine\network\mcpe\protocol\ContainerOpenPacket;
use pocketmine\network\mcpe\protocol\CreativeContentPacket;
use pocketmine\network\mcpe\protocol\InventoryContentPacket;
use pocketmine\network\mcpe\protocol\InventorySlotPacket;
use pocketmine\network\mcpe\protocol\MobArmorEquipmentPacket;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\network\mcpe\protocol\types\inventory\ContainerIds;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStackWrapper;
use pocketmine\network\mcpe\protocol\types\inventory\WindowTypes;
use function getenv;
use function array_map;
use function array_slice;
use function array_values;

final class InventoryTranslator implements Translator{
	public function register(TranslatorRegistry $registry) : void{
		$registry->downgrade(InventoryContentPacket::class, self::content(...));
		$registry->downgrade(InventorySlotPacket::class, self::slot(...));
		$registry->downgrade(CreativeContentPacket::class, self::creative(...));
		$registry->downgrade(MobEquipmentPacket::class, self::equipment(...));
		$registry->downgrade(MobArmorEquipmentPacket::class, static fn(MobArmorEquipmentPacket $packet, Legacy113Session $session) : array => [
			MobArmorEquipmentPacket113::create(
				$packet->actorRuntimeId,
				ItemMap113::toLegacy($packet->head->getItemStack()),
				ItemMap113::toLegacy($packet->chest->getItemStack()),
				ItemMap113::toLegacy($packet->legs->getItemStack()),
				ItemMap113::toLegacy($packet->feet->getItemStack())
			)
		]);
		$registry->downgrade(ContainerOpenPacket::class, static function(ContainerOpenPacket $packet, Legacy113Session $session) : array{
			if(!InventoryState::isDynamicWindow($packet->windowId) || $packet->windowType !== WindowTypes::CONTAINER){
				return [];
			}
			$session->getInventoryState()->openWindow($packet->windowId);
			return [ContainerOpenPacket113::create($packet->windowId, $packet->windowType, $packet->blockPosition, $packet->actorUniqueId)];
		});
		$registry->downgrade(ContainerClosePacket::class, static function(ContainerClosePacket $packet, Legacy113Session $session) : array{
			$state = $session->getInventoryState();
			if(!$state->isOpenWindow($packet->windowId)){
				// A window that was never sent cannot be acknowledged by the client.
				if($packet->server && InventoryState::isDynamicWindow($packet->windowId)){
					return [ContainerClosePacket113::create($packet->windowId)];
				}
				return [];
			}
			$state->closeWindow($packet->windowId);
			return $packet->server ? [ContainerClosePacket113::create($packet->windowId)] : [];
		});
		$registry->upgrade(ContainerClosePacket113::class, static function(ContainerClosePacket113 $packet, Legacy113Session $session) : array{
			$manager = $session->getSession()->getInvManager();
			if($manager === null || !InventoryState::isDynamicWindow($packet->windowId) || $manager->getCurrentWindowId() !== $packet->windowId){
				return [];
			}
			return [ContainerClosePacket::create($packet->windowId, WindowTypes::CONTAINER, false)];
		});
		$registry->upgrade(ContainerSetSlotPacket113::class, self::resendSlot(...));
		$registry->upgrade(MobEquipmentPacket113::class, self::selectHotbar(...));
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
		$slots = array_values(array_map(static fn(ItemStackWrapper $item) : ItemStack113 => ItemMap113::toLegacy($item->getItemStack()), $packet->items));
		$hotbar = [];
		if($window === ContainerSetContentPacket113::WINDOW_INVENTORY){
			for($i = 0; $i < InventoryState::HOTBAR_SIZE; ++$i){
				$slots[] = new ItemStack113(0);
			}
			$hotbar = $state->hotbarLinks();
		}elseif($window === ContainerSetContentPacket113::WINDOW_ARMOR){
			$slots = array_slice($slots, 0, 4);
		}
		return [ContainerSetContentPacket113::create($window, $session->getSession()->getPlayer()?->getId() ?? 0, $slots, $hotbar)];
	}

	/** @return list<ContainerSetSlotPacket113> */
	private static function slot(InventorySlotPacket $packet, Legacy113Session $session) : array{
		$window = self::window($packet->windowId, $session->getInventoryState());
		if($window === null || ($window === ContainerSetContentPacket113::WINDOW_ARMOR && $packet->inventorySlot >= 4)){
			return [];
		}
		return [ContainerSetSlotPacket113::create(
			$window, $packet->inventorySlot, 0, ItemMap113::toLegacy($packet->item->getItemStack()), 0
		)];
	}

	/** @return list<ContainerSetContentPacket113> */
	private static function creative(CreativeContentPacket $packet, Legacy113Session $session) : array{
		$player = $session->getSession()->getPlayer();
		if($player === null){
			return [];
		}
		$slots = [];
		if($player->isCreative(true)){
			foreach($packet->getItems() as $entry){
				$item = ItemMap113::toLegacy($entry->getItem(), markFallback: false);
				if($item->id !== 0){
					$slots["$item->id:$item->meta:$item->nbt"] ??= $item;
				}
			}
		}
		return [ContainerSetContentPacket113::create(ContainerSetContentPacket113::WINDOW_CREATIVE, $player->getId(), array_values($slots), [])];
	}

	/** @return list<MobEquipmentPacket113> */
	private static function equipment(MobEquipmentPacket $packet, Legacy113Session $session) : array{
		$window = self::window($packet->windowId, $session->getInventoryState());
		if($window !== ContainerSetContentPacket113::WINDOW_INVENTORY && $window !== ContainerSetContentPacket113::WINDOW_OFFHAND){
			return [];
		}
		return [MobEquipmentPacket113::create(
			$packet->actorRuntimeId, ItemMap113::toLegacy($packet->item->getItemStack()), $packet->inventorySlot, $packet->hotbarSlot, $window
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
		$manager = $network->getInvManager();
		if(!$inventory->isHotbarSlot($slot)){
			$manager?->syncContents($inventory);
			return [];
		}
		$stack = $network->getTypeConverter()->coreItemStackToNet($inventory->getItem($slot));
		[$legacyId] = ItemMap113::toLegacyId($stack->getId(), $stack->getMeta(), $stack->getBlockRuntimeId());
		$empty = $legacyId === 0;
		if(!$session->getInventoryState()->matchesHotbarLink($slot, $packet->inventorySlot) &&
			!($empty && ($packet->inventorySlot === 0xff || $packet->inventorySlot === 0))){
			$manager?->syncContents($inventory);
			return [];
		}
		$matched = ItemMap113::matchServerStack($packet->item, $stack);
		if($matched === null || ($packet->item->id !== 0 && $packet->item->count !== $stack->getCount())){
			self::sendSlot($session, ContainerSetContentPacket113::WINDOW_INVENTORY, $slot, ItemMap113::toLegacy($stack));
		}
		return [MobEquipmentPacket::create($player->getId(), ItemStackWrapper::legacy($stack), $slot, $slot, ContainerIds::INVENTORY)];
	}

	/** @return list<never> */
	private static function resendSlot(ContainerSetSlotPacket113 $packet, Legacy113Session $session) : array{
		if(getenv("LEGACY113_TRUST_CLIENT") === "1"){
			//test servers only: let the client rearrange its own view so its packets can be captured
			return [];
		}
		$network = $session->getSession();
		$player = $network->getPlayer();
		if($player === null){
			return [];
		}
		$window = $packet->windowId;
		if($window === ContainerSetContentPacket113::WINDOW_HOTBAR){
			$network->getInvManager()?->syncContents($player->getInventory());
			return [];
		}
		$inventory = match($window){
			ContainerSetContentPacket113::WINDOW_INVENTORY => $player->getInventory(),
			ContainerSetContentPacket113::WINDOW_ARMOR => $player->getArmorInventory(),
			ContainerSetContentPacket113::WINDOW_OFFHAND => $player->getOffHandInventory(),
			default => $session->getInventoryState()->isOpenWindow($window) ? $player->getCurrentWindow() : null
		};
		if($inventory !== null && $inventory->slotExists($packet->slot) &&
			($window !== ContainerSetContentPacket113::WINDOW_ARMOR || $packet->slot < 4)){
			$item = $network->getTypeConverter()->coreItemStackToNet($inventory->getItem($packet->slot));
			self::sendSlot($session, $window, $packet->slot, ItemMap113::toLegacy($item));
		}
		return [];
	}

	private static function sendSlot(Legacy113Session $session, int $window, int $slot, ItemStack113 $item) : void{
		$session->getSession()->addToSendBuffer($session->encodePacket(ContainerSetSlotPacket113::create($window, $slot, 0, $item, 0)));
	}
}
