<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\player\Player;

final class Legacy113{
	public const PROTOCOL = 113;
	public const RAKNET_PROTOCOL = 8;
	public const GAME_VERSION = "1.1.5";

	/**
	 * Server-side data (block palettes, item dictionaries, caches) for protocol 113 sessions comes from this
	 * protocol: its item network IDs are the legacy numeric IDs and its blocks carry legacy id:meta.
	 */
	public const BASE_PROTOCOL = ProtocolInfo::PROTOCOL_1_16_0;

	private function __construct(){}

	public static function dataProtocol(int $protocolId) : int{
		return $protocolId === self::PROTOCOL ? self::BASE_PROTOCOL : $protocolId;
	}

	/**
	 * Lets a plugin setting choose how other players move for a 1.1 player: with the walking animation of their legs
	 * (default) or without it, which shows vertical knockback better. No-op for other clients.
	 */
	public static function setLegAnimation(Player $player, bool $enabled) : void{
		$player->getNetworkSession()->getLegacy113()?->setLegAnimation($enabled);
	}

	public static function is(NetworkSession|Player $target) : bool{
		$session = $target instanceof Player ? $target->getNetworkSession() : $target;
		return $session->getProtocolId() === self::PROTOCOL;
	}
}
