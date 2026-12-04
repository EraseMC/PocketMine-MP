<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\translate;

use pocketmine\network\mcpe\legacy\v113\Legacy113;
use pocketmine\network\mcpe\legacy\v113\protocol\ChunkRadiusUpdatedPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ClientToServerHandshakePacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\DisconnectPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\LoginPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\RequestChunkRadiusPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ResourcePackClientResponsePacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ResourcePacksInfoPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ResourcePackStackPacket113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\protocol\ChunkRadiusUpdatedPacket;
use pocketmine\network\mcpe\protocol\DisconnectPacket;
use pocketmine\network\mcpe\protocol\LoginPacket;
use pocketmine\network\mcpe\protocol\RequestChunkRadiusPacket;
use pocketmine\network\mcpe\protocol\ResourcePackClientResponsePacket;
use pocketmine\network\mcpe\protocol\ResourcePacksInfoPacket;
use pocketmine\network\mcpe\protocol\ResourcePackStackPacket;
use pocketmine\network\mcpe\protocol\ServerToClientHandshakePacket;
use pocketmine\network\mcpe\protocol\types\ResourcePackClientResponseStatus;

/**
 * Login, resource packs and chunk radius: the packets of the session start.
 * Resource packs are never offered to 1.1 clients: the server's packs target current clients.
 */
final class LoginTranslator implements Translator{

	public function register(TranslatorRegistry $registry) : void{
		$registry->upgrade(LoginPacket113::class, static fn(LoginPacket113 $packet, Legacy113Session $session) : array => [
			LoginPacket::create(Legacy113::PROTOCOL, $packet->chainJson, $packet->clientDataJwt)
		]);
		$registry->ignore(ClientToServerHandshakePacket113::class, "encryption is never enabled for 1.1 clients");
		$registry->upgrade(ResourcePackClientResponsePacket113::class, static fn(ResourcePackClientResponsePacket113 $packet, Legacy113Session $session) : array => [
			//1.1 sends the status shifted up by one, like every protocol before 1.26.40 (REFUSED = 1 ... COMPLETED = 4)
			ResourcePackClientResponsePacket::create(ResourcePackClientResponseStatus::fromOrdinal($packet->status - 1), $packet->packIds)
		]);
		$registry->upgrade(RequestChunkRadiusPacket113::class, static fn(RequestChunkRadiusPacket113 $packet, Legacy113Session $session) : array => [
			RequestChunkRadiusPacket::create($packet->radius, $packet->radius)
		]);

		$registry->downgrade(DisconnectPacket::class, static fn(DisconnectPacket $packet, Legacy113Session $session) : array => [
			DisconnectPacket113::create($packet->message === null, $packet->message ?? "")
		]);
		$registry->downgrade(ResourcePacksInfoPacket::class, static fn(ResourcePacksInfoPacket $packet, Legacy113Session $session) : array => [
			ResourcePacksInfoPacket113::create(false, [], [])
		]);
		$registry->downgrade(ResourcePackStackPacket::class, static fn(ResourcePackStackPacket $packet, Legacy113Session $session) : array => [
			ResourcePackStackPacket113::create(false, [], [])
		]);
		$registry->downgrade(ChunkRadiusUpdatedPacket::class, static fn(ChunkRadiusUpdatedPacket $packet, Legacy113Session $session) : array => [
			ChunkRadiusUpdatedPacket113::create($packet->radius)
		]);
		$registry->drop(ServerToClientHandshakePacket::class, "encryption is never enabled for 1.1 clients");
	}
}
