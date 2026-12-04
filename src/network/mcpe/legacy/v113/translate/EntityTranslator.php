<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\translate;

use pocketmine\network\mcpe\legacy\v113\convert\MetadataMap113;
use pocketmine\network\mcpe\legacy\v113\protocol\AnimatePacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\EntityEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\SetEntityDataPacket113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\protocol\ActorEventPacket;
use pocketmine\network\mcpe\protocol\AnimatePacket;
use pocketmine\network\mcpe\protocol\SetActorDataPacket;
use pocketmine\network\mcpe\protocol\types\ActorEvent;
use function array_flip;

final class EntityTranslator implements Translator{
	private const ANIMATIONS = [
		AnimatePacket::ACTION_SWING_ARM => AnimatePacket113::ACTION_SWING_ARM,
		AnimatePacket::ACTION_STOP_SLEEP => AnimatePacket113::ACTION_STOP_SLEEP,
		AnimatePacket::ACTION_CRITICAL_HIT => AnimatePacket113::ACTION_CRITICAL_HIT,
		AnimatePacket::ACTION_MAGICAL_CRITICAL_HIT => 5,
		AnimatePacket::ACTION_ROW_RIGHT => 128,
		AnimatePacket::ACTION_ROW_LEFT => 129,
	];

	private const EVENTS = [
		ActorEvent::HURT_ANIMATION => EntityEventPacket113::HURT_ANIMATION,
		ActorEvent::DEATH_ANIMATION => EntityEventPacket113::DEATH_ANIMATION,
		ActorEvent::TAME_FAIL => EntityEventPacket113::TAME_FAIL,
		ActorEvent::TAME_SUCCESS => EntityEventPacket113::TAME_SUCCESS,
		ActorEvent::SHAKE_WET => EntityEventPacket113::SHAKE_WET,
		ActorEvent::USE_ITEM => EntityEventPacket113::USE_ITEM,
		ActorEvent::EATING_ITEM => EntityEventPacket113::USE_ITEM,
		ActorEvent::EAT_GRASS_ANIMATION => EntityEventPacket113::EAT_GRASS_ANIMATION,
		ActorEvent::FISH_HOOK_BUBBLE => EntityEventPacket113::FISH_HOOK_BUBBLE,
		ActorEvent::FISH_HOOK_POSITION => EntityEventPacket113::FISH_HOOK_POSITION,
		ActorEvent::FISH_HOOK_HOOK => EntityEventPacket113::FISH_HOOK_HOOK,
		ActorEvent::FISH_HOOK_TEASE => EntityEventPacket113::FISH_HOOK_TEASE,
		ActorEvent::SQUID_INK_CLOUD => EntityEventPacket113::SQUID_INK_CLOUD,
		ActorEvent::RESPAWN => EntityEventPacket113::RESPAWN,
	];

	public function register(TranslatorRegistry $registry) : void{
		$registry->downgrade(SetActorDataPacket::class, static function(SetActorDataPacket $packet, Legacy113Session $session) : array{
			$metadata = MetadataMap113::convert($packet->metadata, $packet->actorRuntimeId, $session->getEntityState());
			return $metadata !== [] ? [SetEntityDataPacket113::create($packet->actorRuntimeId, $metadata)] : [];
		});

		$legacyToModern = array_flip(self::ANIMATIONS);
		$registry->upgrade(AnimatePacket113::class, static function(AnimatePacket113 $packet, Legacy113Session $session) use ($legacyToModern) : array{
			$action = $legacyToModern[$packet->action] ?? null;
			// Action codes without an equivalent are ignored.
			return $action !== null ? [AnimatePacket::create($packet->entityRuntimeId, $action, $packet->rowTime)] : [];
		});
		$registry->downgrade(AnimatePacket::class, static function(AnimatePacket $packet, Legacy113Session $session) : array{
			$action = self::ANIMATIONS[$packet->action] ?? null;
			// Action codes without a 1.1 equivalent are dropped.
			return $action !== null ? [AnimatePacket113::create($action, $packet->actorRuntimeId, $packet->data)] : [];
		});
		$registry->downgrade(ActorEventPacket::class, static function(ActorEventPacket $packet, Legacy113Session $session) : array{
			$event = self::EVENTS[$packet->eventId] ?? null;
			if($event === null){
				return []; // No 1.1 equivalent for this event.
			}
			$data = $packet->eventId === ActorEvent::EATING_ITEM ? 0 : $packet->eventData; // stage 5: no item map
			return [EntityEventPacket113::create($packet->actorRuntimeId, $event, $data)];
		});
	}
}
