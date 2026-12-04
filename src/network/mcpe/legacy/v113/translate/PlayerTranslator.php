<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\translate;

use pocketmine\math\Vector3;
use pocketmine\network\mcpe\legacy\v113\convert\MetadataMap113;
use pocketmine\network\mcpe\legacy\v113\convert\SkinConverter113;
use pocketmine\network\mcpe\legacy\v113\convert\TextSanitizer113;
use pocketmine\network\mcpe\legacy\v113\protocol\AddPlayerPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\PlayerListPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\PlayerListEntry113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\Skin113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\protocol\AddPlayerPacket;
use pocketmine\network\mcpe\protocol\MobArmorEquipmentPacket;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\network\mcpe\protocol\PlayerListPacket;
use pocketmine\network\mcpe\protocol\types\skin\SkinData;
use pocketmine\player\Player;

final class PlayerTranslator implements Translator{
	public function register(TranslatorRegistry $registry) : void{
		$registry->downgrade(PlayerListPacket::class, self::playerList(...));
		$registry->downgrade(AddPlayerPacket::class, self::addPlayer(...));
		$registry->drop(MobEquipmentPacket::class, "stage 5: no item map");
		$registry->drop(MobArmorEquipmentPacket::class, "stage 5: no item map");
	}

	/** @return list<PlayerListPacket113> */
	private static function playerList(PlayerListPacket $packet, Legacy113Session $session) : array{
		$state = $session->getEntityState();
		$server = $session->getSession()->getPlayer()?->getServer();
		$result = [];
		$entries = [];
		$action = PlayerListPacket113::TYPE_ADD;
		foreach($packet->getEntries() as $entry){
			$add = $entry->type === PlayerListPacket::TYPE_ADD;
			$nextAction = $add ? PlayerListPacket113::TYPE_ADD : PlayerListPacket113::TYPE_REMOVE;
			if($nextAction !== $action && $entries !== []){
				$result[] = PlayerListPacket113::create($action, $entries);
				$entries = [];
			}
			$action = $nextAction;
			$state->setListed($entry->uuid, $add);
			if(!$add){
				$entries[] = new PlayerListEntry113($entry->uuid);
				continue;
			}
			// A player addition can be sent before Server::addOnlinePlayer inserts the player into its list.
			$entity = $server?->getWorldManager()->findEntity($entry->actorUniqueId);
			$player = $entity instanceof Player && $entity->getUniqueId()->equals($entry->uuid) ? $entity : null;
			$entries[] = new PlayerListEntry113(
				$entry->uuid, $entry->actorUniqueId, TextSanitizer113::clean($entry->username),
				self::convertSkin($entry->skinData, $player)
			);
		}
		if($entries !== []){
			$result[] = PlayerListPacket113::create($action, $entries);
		}
		return $result;
	}

	private static function convertSkin(SkinData $skin, ?Player $player) : Skin113{
		// LegacySkinAdapter replaces a persona with a solid-color placeholder when it creates the core Skin.
		$info = $player?->getPlayerInfo();
		if(($info?->getExtraData()["PersonaSkin"] ?? false) === true &&
			$info->getSkin()->getSkinId() === $skin->getSkinId() &&
			$info->getSkin()->getSkinData() === $skin->getSkinImage()->getData()){
			return SkinConverter113::defaultSkin();
		}
		return SkinConverter113::convert($skin);
	}

	/** @return list<AddPlayerPacket113|PlayerListPacket113> */
	private static function addPlayer(AddPlayerPacket $packet, Legacy113Session $session) : array{
		$state = $session->getEntityState();
		$uniqueId = $packet->abilities->getTargetActorUniqueId();
		$runtimeId = $packet->actorRuntimeId;
		$state->registerPlayer($uniqueId, $runtimeId);
		// AddPlayer has feet coordinates; player movement uses the eye position from Human::getOffsetPosition().
		$state->rememberMovement($runtimeId, $packet->position->add(0, 1.621, 0), $packet->pitch, $packet->yaw, $packet->headYaw);

		$name = TextSanitizer113::clean($packet->username);
		$spawn = AddPlayerPacket113::create(
			$packet->uuid, $name, $uniqueId, $runtimeId, $packet->position, $packet->motion ?? Vector3::zero(),
			$packet->pitch, $packet->headYaw, $packet->yaw,
			new ItemStack113(0), // stage 5: no item map
			MetadataMap113::convert($packet->metadata, $runtimeId, $state)
		);
		if($state->isListed($packet->uuid)){
			return [$spawn];
		}

		// The client resolves the skin by UUID when handling AddPlayer. Supply the entry if it arrived early.
		$networkSession = $session->getSession();
		$player = $networkSession->getPlayer()?->getServer()->getPlayerByRawUUID($packet->uuid->getBytes());
		$skin = $player !== null ?
			self::convertSkin($networkSession->getTypeConverter()->getSkinAdapter()->toSkinData($player->getSkin()), $player) :
			SkinConverter113::defaultSkin();
		$add = PlayerListPacket113::create(PlayerListPacket113::TYPE_ADD, [new PlayerListEntry113($packet->uuid, $uniqueId, $name, $skin)]);
		if($player !== null){
			$state->setListed($packet->uuid, true);
			return [$add, $spawn];
		}

		return [$add, $spawn, PlayerListPacket113::create(PlayerListPacket113::TYPE_REMOVE, [new PlayerListEntry113($packet->uuid)])];
	}
}
