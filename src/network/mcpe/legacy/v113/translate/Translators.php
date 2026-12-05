<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\translate;

use pocketmine\network\mcpe\legacy\v113\convert\ItemMap113;
use pocketmine\network\mcpe\legacy\v113\protocol\AddPlayerPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\PlayerActionPacket113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\protocol\AddPlayerPacket;
use pocketmine\player\Player;

final class Translators implements Translator{
	private function __construct(){}

	/**
	 * @return Translator[]
	 */
	public static function all() : array{
		return [
			new LoginTranslator(),
			new SpawnTranslator(),
			new ChatTranslator(),
			new InterfaceTranslator(),
			new UiTranslator(),
			new EntityTranslator(),
			new self(),
			new InventoryTranslator(),
			new BlockTranslator(),
			new ItemTranslator(),
			new CombatTranslator(),
		];
	}

	public function register(TranslatorRegistry $registry) : void{
		// Reuse the stage-three translations and extend the two packets shared with this stage.
		$base = new TranslatorRegistry([new MovementTranslator(), new PlayerTranslator()]);
		foreach($base->getUpgradable() as $class){
			$upgrade = $base->getUpgrader($class) ?? throw new \LogicException("Missing upgrader for $class");
			if($class === PlayerActionPacket113::class){
				$registry->upgrade($class, static function(PlayerActionPacket113 $packet, Legacy113Session $session) use ($upgrade) : array{
					if($packet->action === PlayerActionPacket113::ACTION_RESPAWN || $packet->action === PlayerActionPacket113::ACTION_RELEASE_ITEM){
						return CombatTranslator::playerAction($packet, $session);
					}
					$break = BlockTranslator::breakAction($packet, $session);
					if($break !== null && $packet->action === PlayerActionPacket113::ACTION_START_BREAK){
						$session->queueSwing(targeted: true);
					}
					return $break !== null ? [$break] : $upgrade($packet, $session);
				});
			}else{
				$registry->upgrade($class, $upgrade);
			}
		}
		foreach($base->getDowngradable() as $class){
			$downgrade = $base->getDowngrader($class) ?? throw new \LogicException("Missing downgrader for $class");
			if($class === AddPlayerPacket::class){
				$registry->downgrade($class, static function(AddPlayerPacket $packet, Legacy113Session $session) use ($downgrade) : array{
					$result = $downgrade($packet, $session);
					foreach($result as $legacy){
						if($legacy instanceof AddPlayerPacket113){
							$actor = $session->getSession()->getPlayer()?->getWorld()->getEntity($packet->actorRuntimeId);
							$legacy->heldItem = ItemMap113::fromServerPacket(
								$packet->item->getItemStack(), $actor instanceof Player ? $actor->getInventory()->getItemInHand() : null
							);
						}
					}
					return $result;
				});
			}else{
				$registry->downgrade($class, $downgrade);
			}
		}
	}
}
