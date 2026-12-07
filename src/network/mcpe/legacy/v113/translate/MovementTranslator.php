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
use pocketmine\network\mcpe\legacy\v113\protocol\MoveEntityPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MovePlayerPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\PlayerActionPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\RemoveEntityPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\SetEntityMotionPacket113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\protocol\MoveActorAbsolutePacket;
use pocketmine\network\mcpe\protocol\MoveActorDeltaPacket;
use pocketmine\network\mcpe\protocol\MovePlayerPacket;
use pocketmine\network\mcpe\protocol\RemoveActorPacket;
use pocketmine\network\mcpe\protocol\SetActorMotionPacket;
use pocketmine\network\mcpe\protocol\SetLocalPlayerAsInitializedPacket;
use pocketmine\player\Player;

final class MovementTranslator implements Translator{
	/** Eye height of the 1.1 player; the core adds 0.001 on top so the client does not sink into the ground. */
	private const EYE_HEIGHT = 1.62;

	public function register(TranslatorRegistry $registry) : void{
		$registry->upgrade(MovePlayerPacket113::class, static function(MovePlayerPacket113 $packet, Legacy113Session $session) : array{
			$input = $session->getInputSynthesizer()->move($packet);
			if($session->isReady()){
				return [$input];
			}

			$session->markReady();
			return [SetLocalPlayerAsInitializedPacket::create($packet->entityRuntimeId), $input];
		});
		$registry->upgrade(PlayerActionPacket113::class, static function(PlayerActionPacket113 $packet, Legacy113Session $session) : array{
			$input = $session->getInputSynthesizer()->action($packet->action);
			return $input !== null ? [$input] : [];
		});
		$registry->downgrade(MovePlayerPacket::class, static function(MovePlayerPacket $packet, Legacy113Session $session) : array{
			$state = $session->getEntityState();
			if($state->isHidden($packet->actorRuntimeId)){
				return [];
			}
			$state->rememberMovement($packet->actorRuntimeId, $packet->position, $packet->pitch, $packet->yaw, $packet->headYaw);
			$remote = $state->isPlayer($packet->actorRuntimeId) && $session->getSession()->getPlayer()?->getId() !== $packet->actorRuntimeId;
			$mode = match($packet->mode){
				MovePlayerPacket::MODE_RESET => MovePlayerPacket113::MODE_RESET,
				MovePlayerPacket::MODE_TELEPORT => MovePlayerPacket113::MODE_TELEPORT,
				MovePlayerPacket::MODE_PITCH => MovePlayerPacket113::MODE_PITCH,
				default => MovePlayerPacket113::MODE_NORMAL
			};
			if($remote){
				$actor = $session->getSession()->getPlayer()?->getWorld()->getEntity($packet->actorRuntimeId);
				return [MoveEntityPacket113::create(
					$packet->actorRuntimeId, $packet->position, $packet->pitch, $packet->headYaw, $packet->yaw,
					$packet->onGround && (!($actor instanceof Player) || $session->showsLegAnimation()),
					$mode === MovePlayerPacket113::MODE_TELEPORT || $mode === MovePlayerPacket113::MODE_RESET
				)];
			}
			if($mode === MovePlayerPacket113::MODE_TELEPORT || $mode === MovePlayerPacket113::MODE_RESET){
				$session->getInputSynthesizer()->teleported($packet->position);
			}
			return [MovePlayerPacket113::create(
				$packet->actorRuntimeId, self::ownPosition($packet->position, $mode), $packet->pitch, $packet->yaw, $packet->headYaw,
				$mode, $packet->onGround, $packet->ridingActorRuntimeId,
				$packet->telemetryData?->getCause() ?? 0, $packet->telemetryData?->getSourceActorType() ?? 0
			)];
		});
		$registry->downgrade(MoveActorAbsolutePacket::class, static function(MoveActorAbsolutePacket $packet, Legacy113Session $session) : array{
			if($session->getEntityState()->isHidden($packet->actorRuntimeId)){
				return [];
			}
			$session->getEntityState()->rememberMovement($packet->actorRuntimeId, $packet->position, $packet->pitch, $packet->yaw, $packet->headYaw);
			return [self::actorMovement(
				$session, $packet->actorRuntimeId, $packet->position, $packet->pitch, $packet->yaw, $packet->headYaw,
				($packet->flags & MoveActorAbsolutePacket::FLAG_GROUND) !== 0,
				($packet->flags & (MoveActorAbsolutePacket::FLAG_TELEPORT | MoveActorAbsolutePacket::FLAG_FORCE_MOVE_LOCAL_ENTITY)) !== 0
			)];
		});
		$registry->downgrade(MoveActorDeltaPacket::class, static function(MoveActorDeltaPacket $packet, Legacy113Session $session) : array{
			if($session->getEntityState()->isHidden($packet->actorRuntimeId)){
				return [];
			}
			$movement = $session->getEntityState()->mergeMovement($packet);
			if($movement === null){
				return [];
			}
			return [self::actorMovement(
				$session, $packet->actorRuntimeId, $movement["position"], $movement["pitch"], $movement["yaw"], $movement["headYaw"],
				$packet->onGround, $packet->teleport || $packet->forceMoveLocalEntity
			)];
		});
		$registry->downgrade(SetActorMotionPacket::class, static function(SetActorMotionPacket $packet, Legacy113Session $session) : array{
			$state = $session->getEntityState();
			$runtimeId = $packet->actorRuntimeId;
			// Remote player models (including Human bots) interpolate MoveEntity updates. Applying their
			// knockback locally as well makes the client predict a second trajectory between updates.
			if($state->isHidden($runtimeId) || ($state->isPlayer($runtimeId) && $session->getSession()->getPlayer()?->getId() !== $runtimeId)){
				return [];
			}
			return [SetEntityMotionPacket113::create($runtimeId, $packet->motion)];
		});
		$registry->downgrade(RemoveActorPacket::class, static function(RemoveActorPacket $packet, Legacy113Session $session) : array{
			$state = $session->getEntityState();
			$hidden = $state->isHiddenUniqueId($packet->actorUniqueId);
			$state->remove($packet->actorUniqueId);
			return $hidden ? [] : [RemoveEntityPacket113::create($packet->actorUniqueId)];
		});
	}

	/**
	 * The core sends the local player at eye height. The 1.1 client reads MODE_TELEPORT as the feet position and
	 * adds the eye height itself (every teleport left it 1.62 blocks up in the air), the other modes as eye height.
	 */
	private static function ownPosition(Vector3 $eyePosition, int $mode) : Vector3{
		return $mode === MovePlayerPacket113::MODE_TELEPORT ? $eyePosition->subtract(0, self::EYE_HEIGHT, 0) : $eyePosition;
	}

	private static function actorMovement(
		Legacy113Session $session, int $runtimeId, Vector3 $position, float $pitch, float $yaw, float $headYaw,
		bool $onGround, bool $teleport
	) : MovePlayerPacket113|MoveEntityPacket113{
		$viewer = $session->getSession()->getPlayer();
		if($viewer?->getId() === $runtimeId){
			if($teleport){
				$session->getInputSynthesizer()->teleported($position);
			}
			$mode = $teleport ? MovePlayerPacket113::MODE_TELEPORT : MovePlayerPacket113::MODE_NORMAL;
			return MovePlayerPacket113::create(
				$runtimeId, self::ownPosition($position, $mode), $pitch, $yaw, $headYaw, $mode, $onGround, 0, 0, 0
			);
		}
		// Remote movement uses MoveEntity so the 1.1 client can interpolate successive positions.
		$actor = $session->getEntityState()->isPlayer($runtimeId) ? $viewer?->getWorld()->getEntity($runtimeId) : null;
		return MoveEntityPacket113::create(
			$runtimeId, $position, $pitch, $headYaw, $yaw, $onGround && (!($actor instanceof Player) || $session->showsLegAnimation()), $teleport
		);
	}
}
