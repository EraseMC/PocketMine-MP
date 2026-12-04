<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\translate;

use pocketmine\item\ConsumableItem;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\handler\DeathPacketHandler;
use pocketmine\network\mcpe\legacy\v113\protocol\EntityEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\EntityFallPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\PlayerActionPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\RespawnPacket113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\protocol\DeathInfoPacket;
use pocketmine\network\mcpe\protocol\InventoryTransactionPacket;
use pocketmine\network\mcpe\protocol\PlayerActionPacket;
use pocketmine\network\mcpe\protocol\PlayerStartItemCooldownPacket;
use pocketmine\network\mcpe\protocol\RespawnPacket;
use pocketmine\network\mcpe\protocol\types\inventory\HandSlot;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStackWrapper;
use pocketmine\network\mcpe\protocol\types\inventory\ReleaseItemTransactionData;
use pocketmine\network\mcpe\protocol\types\PlayerAction;

final class CombatTranslator implements Translator{
	public function register(TranslatorRegistry $registry) : void{
		$registry->upgrade(EntityEventPacket113::class, static function(EntityEventPacket113 $packet, Legacy113Session $session) : array{
			$player = $session->getSession()->getPlayer();
			if($packet->event !== EntityEventPacket113::USE_ITEM || $player === null || !$player->isAlive() ||
				!$player->isUsingItem() || !($player->getInventory()->getItemInHand() instanceof ConsumableItem)){
				return [];
			}
			// The 407 handler completes consumption on a second click, and does not handle ACTION_CONSUME.
			return [BlockTranslator::finishConsumption($player, $session)];
		});
		$registry->ignore(EntityFallPacket113::class, "The server calculates fall damage from movement");
		$registry->drop(DeathInfoPacket::class, "1.1 displays the standard death screen and receives the death message in chat");
		$registry->drop(PlayerStartItemCooldownPacket::class, "1.1 has no cooldown packet; cooldowns are enforced by the server");
		$registry->downgrade(RespawnPacket::class, static function(RespawnPacket $packet, Legacy113Session $session) : array{
			if($packet->respawnState !== RespawnPacket::SEARCHING_FOR_SPAWN){
				return [];
			}
			$session->getInputSynthesizer()->resetMovement();
			$session->getBlockInteractionState()->clearBreak();
			return [RespawnPacket113::create($packet->position)];
		});
	}

	/** @return list<InventoryTransactionPacket|PlayerActionPacket> */
	public static function playerAction(PlayerActionPacket113 $packet, Legacy113Session $session) : array{
		$network = $session->getSession();
		$player = $network->getPlayer();
		if($player === null){
			return [];
		}
		if($packet->action === PlayerActionPacket113::ACTION_RESPAWN && $network->getHandler() instanceof DeathPacketHandler){
			return [PlayerActionPacket::create($player->getId(), PlayerAction::RESPAWN, $packet->position, $packet->position, $packet->face)];
		}
		if($packet->action !== PlayerActionPacket113::ACTION_RELEASE_ITEM || !$player->isAlive() || !$player->isUsingItem()){
			return [];
		}
		$inventory = $player->getInventory();
		$item = $network->getTypeConverter()->coreItemStackToNet($inventory->getItemInHand());
		return [InventoryTransactionPacket::create(0, null, ReleaseItemTransactionData::new(
			[], ReleaseItemTransactionData::ACTION_RELEASE, $inventory->getHeldItemIndex(),
			ItemStackWrapper::legacy($item), $player->getEyePos(), HandSlot::MAINHAND
		))];
	}
}
