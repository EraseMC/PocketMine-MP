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

final class MovementTranslator implements Translator{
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
			return [MovePlayerPacket113::create(
				$packet->actorRuntimeId, $packet->position, $packet->pitch,
				$remote ? $packet->headYaw : $packet->yaw, $remote ? $packet->yaw : $packet->headYaw,
				$mode, !$remote && $packet->onGround, $packet->ridingActorRuntimeId,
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
		$registry->downgrade(SetActorMotionPacket::class, static fn(SetActorMotionPacket $packet, Legacy113Session $session) : array => $session->getEntityState()->isHidden($packet->actorRuntimeId) ? [] : [
			SetEntityMotionPacket113::create($packet->actorRuntimeId, $packet->motion)
		]);
		$registry->downgrade(RemoveActorPacket::class, static function(RemoveActorPacket $packet, Legacy113Session $session) : array{
			$state = $session->getEntityState();
			$hidden = $state->isHiddenUniqueId($packet->actorUniqueId);
			$state->remove($packet->actorUniqueId);
			return $hidden ? [] : [RemoveEntityPacket113::create($packet->actorUniqueId)];
		});
	}

	private static function actorMovement(
		Legacy113Session $session, int $runtimeId, Vector3 $position, float $pitch, float $yaw, float $headYaw,
		bool $onGround, bool $teleport
	) : MovePlayerPacket113|MoveEntityPacket113{
		$local = $session->getSession()->getPlayer()?->getId() === $runtimeId;
		if($local || $session->getEntityState()->isPlayer($runtimeId)){
			// Steadfast2 PacketMaker writes pitch, head yaw, body yaw, and a cleared ground flag for viewers.
			return MovePlayerPacket113::create(
				$runtimeId, $position, $pitch, $local ? $yaw : $headYaw, $local ? $headYaw : $yaw,
				$teleport ? MovePlayerPacket113::MODE_TELEPORT : MovePlayerPacket113::MODE_NORMAL, $local && $onGround, 0, 0, 0
			);
		}
		return MoveEntityPacket113::create($runtimeId, $position, $pitch, $headYaw, $yaw, $onGround, $teleport);
	}
}
