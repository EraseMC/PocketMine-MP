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
use pocketmine\network\mcpe\legacy\v113\convert\EffectMap113;
use pocketmine\network\mcpe\legacy\v113\convert\EntityMap113;
use pocketmine\network\mcpe\legacy\v113\convert\MetadataMap113;
use pocketmine\network\mcpe\legacy\v113\protocol\AddEntityPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\AnimatePacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\EntityEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MobEffectPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\SetEntityDataPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\SetEntityLinkPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\SpawnExperienceOrbPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\EntityAttribute113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\EntityLink113;
use pocketmine\network\mcpe\legacy\v113\session\EntityState;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\protocol\ActorEventPacket;
use pocketmine\network\mcpe\protocol\AddActorPacket;
use pocketmine\network\mcpe\protocol\AnimatePacket;
use pocketmine\network\mcpe\protocol\MobEffectPacket;
use pocketmine\network\mcpe\protocol\SetActorDataPacket;
use pocketmine\network\mcpe\protocol\SetActorLinkPacket;
use pocketmine\network\mcpe\protocol\types\ActorEvent;
use pocketmine\network\mcpe\protocol\types\entity\EntityLink;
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
		ActorEvent::EAT_GRASS_ANIMATION => EntityEventPacket113::EAT_GRASS_ANIMATION,
		ActorEvent::FISH_HOOK_BUBBLE => EntityEventPacket113::FISH_HOOK_BUBBLE,
		ActorEvent::FISH_HOOK_POSITION => EntityEventPacket113::FISH_HOOK_POSITION,
		ActorEvent::FISH_HOOK_HOOK => EntityEventPacket113::FISH_HOOK_HOOK,
		ActorEvent::FISH_HOOK_TEASE => EntityEventPacket113::FISH_HOOK_TEASE,
		ActorEvent::SQUID_INK_CLOUD => EntityEventPacket113::SQUID_INK_CLOUD,
		ActorEvent::RESPAWN => EntityEventPacket113::RESPAWN,
	];

	public function register(TranslatorRegistry $registry) : void{
		$registry->downgrade(AddActorPacket::class, self::spawn(...));
		$registry->downgrade(SetActorDataPacket::class, static function(SetActorDataPacket $packet, Legacy113Session $session) : array{
			$state = $session->getEntityState();
			if($state->isHidden($packet->actorRuntimeId)){
				return [];
			}
			$metadata = MetadataMap113::convert($packet->metadata, $packet->actorRuntimeId, $state);
			return $metadata !== [] ? [SetEntityDataPacket113::create($packet->actorRuntimeId, $metadata)] : [];
		});
		$registry->downgrade(SetActorLinkPacket::class, static function(SetActorLinkPacket $packet, Legacy113Session $session) : array{
			$link = self::link($packet->link, $session->getEntityState());
			return $link !== null ? [SetEntityLinkPacket113::create($link->from, $link->to, $link->type)] : [];
		});
		$registry->downgrade(MobEffectPacket::class, static function(MobEffectPacket $packet, Legacy113Session $session) : array{
			$effect = EffectMap113::toLegacy($packet->effectId);
			$event = match($packet->eventId){
				MobEffectPacket::EVENT_ADD => MobEffectPacket113::EVENT_ADD,
				MobEffectPacket::EVENT_MODIFY => MobEffectPacket113::EVENT_MODIFY,
				MobEffectPacket::EVENT_REMOVE => MobEffectPacket113::EVENT_REMOVE,
				default => null
			};
			if($effect === null || $event === null || $session->getEntityState()->isHidden($packet->actorRuntimeId)){
				return [];
			}
			return [MobEffectPacket113::create($packet->actorRuntimeId, $event, $effect, $packet->amplifier, $packet->particles, $packet->duration)];
		});
		$registry->ignore(SpawnExperienceOrbPacket113::class, "The server spawns experience orbs as AddActor");

		$legacyToModern = array_flip(self::ANIMATIONS);
		$registry->upgrade(AnimatePacket113::class, static function(AnimatePacket113 $packet, Legacy113Session $session) use ($legacyToModern) : array{
			if($packet->action === AnimatePacket113::ACTION_SWING_ARM){
				$session->queueSwing(targeted: false);
				return [];
			}
			$action = $legacyToModern[$packet->action] ?? null;
			// Action codes without an equivalent are ignored.
			return $action !== null ? [AnimatePacket::create($packet->entityRuntimeId, $action, $packet->rowTime)] : [];
		});
		$registry->downgrade(AnimatePacket::class, static function(AnimatePacket $packet, Legacy113Session $session) : array{
			$action = self::ANIMATIONS[$packet->action] ?? null;
			// Action codes without a 1.1 equivalent are dropped.
			return $action !== null && !$session->getEntityState()->isHidden($packet->actorRuntimeId) ?
				[AnimatePacket113::create($action, $packet->actorRuntimeId, $packet->data)] : [];
		});
		$registry->downgrade(ActorEventPacket::class, static function(ActorEventPacket $packet, Legacy113Session $session) : array{
			if($packet->eventId === ActorEvent::ARM_SWING){
				// PM 5 swings arms with an entity event; 1.1 only knows the Animate swing.
				return $session->getEntityState()->isHidden($packet->actorRuntimeId) ? [] :
					[AnimatePacket113::create(AnimatePacket113::ACTION_SWING_ARM, $packet->actorRuntimeId, 0.0)];
			}
			$event = self::EVENTS[$packet->eventId] ?? null;
			if($event === null || $session->getEntityState()->isHidden($packet->actorRuntimeId)){
				return []; // No 1.1 equivalent for this event.
			}
			return [EntityEventPacket113::create($packet->actorRuntimeId, $event, $packet->eventData)];
		});
	}

	/** @return list<AddEntityPacket113> */
	private static function spawn(AddActorPacket $packet, Legacy113Session $session) : array{
		$type = EntityMap113::toLegacy($packet->type);
		$state = $session->getEntityState();
		if($type === null){
			$state->hideActor($packet->actorUniqueId, $packet->actorRuntimeId);
			return [];
		}
		$state->registerActor($packet->actorUniqueId, $packet->actorRuntimeId, $type);
		$state->rememberMovement($packet->actorRuntimeId, $packet->position, $packet->pitch, $packet->yaw, $packet->headYaw);
		$attributes = [];
		foreach($packet->attributes as $attribute){
			if(SpawnTranslator::supportsAttribute($attribute->getId())){
				$attributes[] = new EntityAttribute113($attribute->getId(), $attribute->getMin(), $attribute->getCurrent(), $attribute->getMax());
			}
		}
		$links = [];
		foreach($packet->links as $modernLink){
			$link = self::link($modernLink, $state);
			if($link !== null){
				$links[] = $link;
			}
		}
		return [AddEntityPacket113::create(
			$packet->actorUniqueId, $packet->actorRuntimeId, $type, $packet->position, $packet->motion ?? Vector3::zero(),
			$packet->pitch, $packet->yaw, $attributes, MetadataMap113::convert($packet->metadata, $packet->actorRuntimeId, $state), $links
		)];
	}

	private static function link(EntityLink $link, EntityState $state) : ?EntityLink113{
		if($state->isHiddenUniqueId($link->fromActorUniqueId) || $state->isHiddenUniqueId($link->toActorUniqueId)){
			return null;
		}
		return new EntityLink113($link->fromActorUniqueId, $link->toActorUniqueId, $link->type);
	}
}
