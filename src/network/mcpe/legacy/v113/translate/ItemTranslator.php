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

use pocketmine\entity\object\ItemEntity;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\legacy\v113\convert\ItemMap113;
use pocketmine\network\mcpe\legacy\v113\convert\MetadataMap113;
use pocketmine\network\mcpe\legacy\v113\protocol\AddItemEntityPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\InteractPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\TakeItemEntityPacket113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\protocol\AddItemActorPacket;
use pocketmine\network\mcpe\protocol\InventoryTransactionPacket;
use pocketmine\network\mcpe\protocol\TakeItemActorPacket;
use pocketmine\network\mcpe\protocol\types\inventory\HandSlot;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStackWrapper;
use pocketmine\network\mcpe\protocol\types\inventory\UseItemOnEntityTransactionData;

final class ItemTranslator implements Translator{
	public function register(TranslatorRegistry $registry) : void{
		$registry->downgrade(AddItemActorPacket::class, static function(AddItemActorPacket $packet, Legacy113Session $session) : array{
			$entity = $session->getSession()->getPlayer()?->getWorld()->getEntity($packet->actorRuntimeId);
			$item = ItemMap113::fromServerPacket($packet->item->getItemStack(), $entity instanceof ItemEntity ? $entity->getItem() : null);
			if($item->id === 0){
				return [];
			}
			$state = $session->getEntityState();
			$state->registerActor($packet->actorUniqueId, $packet->actorRuntimeId);
			$state->rememberMovement($packet->actorRuntimeId, $packet->position, 0.0, 0.0, 0.0);
			return [AddItemEntityPacket113::create(
				$packet->actorUniqueId, $packet->actorRuntimeId, $item, $packet->position, $packet->motion ?? Vector3::zero(),
				MetadataMap113::convert($packet->metadata, $packet->actorRuntimeId, $state)
			)];
		});
		$registry->downgrade(TakeItemActorPacket::class, static fn(TakeItemActorPacket $packet, Legacy113Session $session) : array => [
			TakeItemEntityPacket113::create($packet->itemActorRuntimeId, $packet->takerActorRuntimeId)
		]);
		$registry->upgrade(InteractPacket113::class, self::interact(...));
	}

	/** @return list<InventoryTransactionPacket> */
	private static function interact(InteractPacket113 $packet, Legacy113Session $session) : array{
		$action = match($packet->action){
			InteractPacket113::ACTION_RIGHT_CLICK => UseItemOnEntityTransactionData::ACTION_INTERACT,
			InteractPacket113::ACTION_LEFT_CLICK => UseItemOnEntityTransactionData::ACTION_ATTACK,
			default => null
		};
		$network = $session->getSession();
		$player = $network->getPlayer();
		if($action === null || $player === null || $packet->target <= 0 || $packet->target === $player->getId() ||
			$session->getEntityState()->isHidden($packet->target)){
			return [];
		}
		if($action === UseItemOnEntityTransactionData::ACTION_ATTACK){
			$session->queueSwing(targeted: true);
		}
		$inventory = $player->getInventory();
		$item = $network->getTypeConverter()->coreItemStackToNet($inventory->getItemInHand());
		return [InventoryTransactionPacket::create(0, null, UseItemOnEntityTransactionData::new(
			[], $packet->target, $action, $inventory->getHeldItemIndex(), HandSlot::MAINHAND,
			ItemStackWrapper::legacy($item), $player->getPosition(), Vector3::zero()
		))];
	}
}
