<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\session;

use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\MoveActorDeltaPacket;
use Ramsey\Uuid\UuidInterface;

/** @phpstan-type Transform array{position: Vector3, pitch: float, yaw: float, headYaw: float} */
final class EntityState{
	/** @var array<int, true> */
	private array $players = [];
	/** @var array<int, int> */
	private array $runtimeIds = [];
	/** @var array<int, int> */
	private array $actorTypes = [];
	/** @var array<int, true> */
	private array $hiddenActors = [];
	/** @var array<string, true> */
	private array $listed = [];
	/** @var array<int, array{x: float|null, y: float|null, z: float|null, pitch: float, yaw: float, headYaw: float}> */
	private array $transforms = [];
	/** @var array<int, int> */
	private array $flags = [];
	/** @var array<int, bool> */
	private array $alwaysShowNametag = [];

	public function registerPlayer(int $uniqueId, int $runtimeId) : void{
		$this->registerActor($uniqueId, $runtimeId);
		$this->players[$runtimeId] = true;
	}

	public function registerActor(int $uniqueId, int $runtimeId, ?int $type = null) : void{
		$this->runtimeIds[$uniqueId] = $runtimeId;
		unset($this->hiddenActors[$runtimeId]);
		if($type !== null){
			$this->actorTypes[$runtimeId] = $type;
		}
	}

	public function hideActor(int $uniqueId, int $runtimeId) : void{
		$this->registerActor($uniqueId, $runtimeId);
		$this->hiddenActors[$runtimeId] = true;
	}

	public function isHidden(int $runtimeId) : bool{
		return isset($this->hiddenActors[$runtimeId]);
	}

	public function isHiddenUniqueId(int $uniqueId) : bool{
		return $this->isHidden($this->runtimeIds[$uniqueId] ?? $uniqueId);
	}

	public function getActorType(int $runtimeId) : ?int{
		return $this->actorTypes[$runtimeId] ?? null;
	}

	public function isPlayer(int $runtimeId) : bool{
		return isset($this->players[$runtimeId]);
	}

	public function isListed(UuidInterface $uuid) : bool{
		return isset($this->listed[$uuid->getBytes()]);
	}

	public function setListed(UuidInterface $uuid, bool $listed) : void{
		if($listed){
			$this->listed[$uuid->getBytes()] = true;
		}else{
			unset($this->listed[$uuid->getBytes()]);
		}
	}

	public function remove(int $uniqueId) : void{
		$runtimeId = $this->runtimeIds[$uniqueId] ?? $uniqueId;
		unset($this->runtimeIds[$uniqueId], $this->players[$runtimeId], $this->transforms[$runtimeId], $this->flags[$runtimeId], $this->alwaysShowNametag[$runtimeId]);
		unset($this->actorTypes[$runtimeId], $this->hiddenActors[$runtimeId]);
	}

	public function rememberMovement(int $runtimeId, Vector3 $position, float $pitch, float $yaw, float $headYaw) : void{
		$this->transforms[$runtimeId] = [
			"x" => $position->x, "y" => $position->y, "z" => $position->z,
			"pitch" => $pitch, "yaw" => $yaw, "headYaw" => $headYaw,
		];
	}

	/** @return Transform|null */
	public function mergeMovement(MoveActorDeltaPacket $packet) : ?array{
		$previous = $this->transforms[$packet->actorRuntimeId] ?? null;
		$x = $packet->xPos ?? $previous["x"] ?? null;
		$y = $packet->yPos ?? $previous["y"] ?? null;
		$z = $packet->zPos ?? $previous["z"] ?? null;
		$pitch = $packet->pitch ?? $previous["pitch"] ?? 0.0;
		$yaw = $packet->yaw ?? $previous["yaw"] ?? 0.0;
		$headYaw = $packet->headYaw ?? $previous["headYaw"] ?? 0.0;
		$this->transforms[$packet->actorRuntimeId] = [
			"x" => $x, "y" => $y, "z" => $z,
			"pitch" => $pitch, "yaw" => $yaw, "headYaw" => $headYaw,
		];
		if($x === null || $y === null || $z === null){
			return null; // Wait until all coordinates for this runtime ID are known.
		}

		return ["position" => new Vector3($x, $y, $z), "pitch" => $pitch, "yaw" => $yaw, "headYaw" => $headYaw];
	}

	/** @return array{int, bool|null} */
	public function mergeMetadataFlags(int $runtimeId, ?int $flags, ?int $alwaysShowNametag) : array{
		if($flags !== null){
			$this->flags[$runtimeId] = $flags;
		}
		if($alwaysShowNametag !== null){
			if($alwaysShowNametag === -1){
				unset($this->alwaysShowNametag[$runtimeId]);
			}else{
				$this->alwaysShowNametag[$runtimeId] = $alwaysShowNametag === 1;
			}
		}
		return [$this->flags[$runtimeId] ?? 0, $this->alwaysShowNametag[$runtimeId] ?? null];
	}
}
