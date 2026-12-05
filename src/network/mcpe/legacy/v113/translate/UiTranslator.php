<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\translate;

use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\protocol\ClientboundCloseFormPacket;
use pocketmine\network\mcpe\protocol\ModalFormRequestPacket;
use pocketmine\network\mcpe\protocol\RemoveObjectivePacket;
use pocketmine\network\mcpe\protocol\SetDisplayObjectivePacket;
use pocketmine\network\mcpe\protocol\SetScorePacket;
use pocketmine\network\mcpe\protocol\SetScoreboardIdentityPacket;
use pocketmine\network\mcpe\protocol\ToastRequestPacket;

final class UiTranslator implements Translator{
	public function register(TranslatorRegistry $registry) : void{
		$registry->downgrade(ModalFormRequestPacket::class, static function(ModalFormRequestPacket $packet, Legacy113Session $session) : array{
			$session->getFormFallback()->enqueue($packet);
			return [];
		});
		$registry->downgrade(ClientboundCloseFormPacket::class, static function(ClientboundCloseFormPacket $packet, Legacy113Session $session) : array{
			$session->getFormFallback()->closeAll();
			return [];
		});
		$registry->downgrade(SetDisplayObjectivePacket::class, static function(SetDisplayObjectivePacket $packet, Legacy113Session $session) : array{
			$session->getScoreboardFallback()->display($packet);
			return [];
		});
		$registry->downgrade(SetScorePacket::class, static function(SetScorePacket $packet, Legacy113Session $session) : array{
			$session->getScoreboardFallback()->update($packet);
			return [];
		});
		$registry->downgrade(RemoveObjectivePacket::class, static function(RemoveObjectivePacket $packet, Legacy113Session $session) : array{
			$session->getScoreboardFallback()->remove($packet);
			return [];
		});
		$registry->downgrade(SetScoreboardIdentityPacket::class, static function(SetScoreboardIdentityPacket $packet, Legacy113Session $session) : array{
			$session->getScoreboardFallback()->identities($packet);
			return [];
		});
		$registry->drop(ToastRequestPacket::class, "1.1 does not display toast notifications");
	}
}
