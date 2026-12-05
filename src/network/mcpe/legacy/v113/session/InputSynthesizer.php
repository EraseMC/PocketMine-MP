<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\session;

use pocketmine\math\Vector2;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\legacy\v113\protocol\MovePlayerPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\PlayerActionPacket113;
use pocketmine\network\mcpe\protocol\PlayerAuthInputPacket;
use pocketmine\network\mcpe\protocol\serializer\BitSet;
use pocketmine\network\mcpe\protocol\types\InputMode;
use pocketmine\network\mcpe\protocol\types\InteractionMode;
use pocketmine\network\mcpe\protocol\types\PlayerAuthInputFlags;
use pocketmine\network\mcpe\protocol\types\PlayMode;
use function hrtime;
use function intdiv;
use function is_finite;
use function max;

final class InputSynthesizer{
	private ?MovePlayerPacket113 $lastMove = null;
	private bool $sprinting = false;
	private bool $sneaking = false;
	private bool $sentMissedSwing = false;
	private const TICK_NANOS = 50_000_000;

	/**
	 * Tick of the synthesized input. 1.1 sends nothing while standing still and every action is a separate
	 * packet, so a per-packet counter runs ahead of real time and trips client tick-rate checks (anticheat
	 * timers, per-tick speed). Instead the tick counts real 50 ms intervals since the first input and never
	 * decreases; inputs within one interval share a tick.
	 */
	private int $tick = 0;
	private int $origin = -1;
	/** @phpstan-var \Closure() : int */
	private \Closure $clock;

	private InputMode $inputMode = InputMode::MOUSE_KEYBOARD;
	/**
	 * Where the server last teleported the player (eye position) and when. The core ignores movement farther than one
	 * block from a teleport until the client confirms it, but the 1.1 client pushes itself out of the block it lands
	 * in (an ender pearl in the ground lifts it by more than a block) and the core would never hear from it again.
	 */
	private ?Vector3 $teleport = null;
	private int $teleportAt = 0;
	private const TELEPORT_ACK_DISTANCE_SQUARED = 16;
	private const TELEPORT_ACK_TIMEOUT_NANOS = 2_000_000_000;

	/** @phpstan-param (\Closure() : int)|null $clock monotonic nanoseconds */
	public function __construct(?\Closure $clock = null){
		$this->clock = $clock ?? static fn() : int => (int) hrtime(true);
	}

	/**
	 * 1.1 reports its input mode only in the login client data; plugins and anticheat read it from every input.
	 */
	public function setInputMode(InputMode $inputMode) : void{
		$this->inputMode = $inputMode;
	}

	public function resetMovement() : void{
		$this->lastMove = null;
		$this->sprinting = false;
		$this->sneaking = false;
		$this->sentMissedSwing = false;
	}

	/** @return list<PlayerAuthInputPacket> */
	public function missedSwing() : array{
		$move = $this->lastMove;
		if($move === null){
			return [];
		}
		// InGamePacketHandler only processes action flags when the bitset changes.
		$inputs = $this->sentMissedSwing ? [$this->createInput($move)] : [];
		$inputs[] = $this->createInput($move, PlayerAuthInputFlags::MISSED_SWING);
		return $inputs;
	}

	public function teleported(Vector3 $eyePosition) : void{
		$this->teleport = $eyePosition;
		$this->teleportAt = ($this->clock)();
	}

	public function move(MovePlayerPacket113 $packet) : PlayerAuthInputPacket{
		$acknowledged = $this->acknowledgeTeleport($packet);
		if($acknowledged !== null){
			$this->lastMove = $packet;
			return $this->createInput($acknowledged);
		}
		$position = $packet->position;
		if(is_finite($position->x) && is_finite($position->y) && is_finite($position->z) &&
			is_finite($packet->pitch) && is_finite($packet->yaw) && is_finite($packet->headYaw)){
			$this->lastMove = $packet;
		}
		return $this->createInput($packet);
	}

	public function action(int $action) : ?PlayerAuthInputPacket{
		if($this->lastMove === null){
			return null;
		}

		$flag = match($action){
			PlayerActionPacket113::ACTION_START_SPRINT => PlayerAuthInputFlags::START_SPRINTING,
			PlayerActionPacket113::ACTION_STOP_SPRINT => PlayerAuthInputFlags::STOP_SPRINTING,
			PlayerActionPacket113::ACTION_START_SNEAK => PlayerAuthInputFlags::START_SNEAKING,
			PlayerActionPacket113::ACTION_STOP_SNEAK => PlayerAuthInputFlags::STOP_SNEAKING,
			PlayerActionPacket113::ACTION_JUMP => PlayerAuthInputFlags::START_JUMPING,
			default => null // stage 4: block and other gameplay actions
		};
		if($flag === null){
			return null;
		}

		switch($flag){
			case PlayerAuthInputFlags::START_SPRINTING:
			case PlayerAuthInputFlags::STOP_SPRINTING:
				$this->sprinting = $flag === PlayerAuthInputFlags::START_SPRINTING;
				break;
			case PlayerAuthInputFlags::START_SNEAKING:
			case PlayerAuthInputFlags::STOP_SNEAKING:
				$this->sneaking = $flag === PlayerAuthInputFlags::START_SNEAKING;
				break;
		}

		return $this->createInput($this->lastMove, $flag);
	}

	private function createInput(MovePlayerPacket113 $move, ?int $actionFlag = null) : PlayerAuthInputPacket{
		$this->sentMissedSwing = $actionFlag === PlayerAuthInputFlags::MISSED_SWING;
		$flags = new BitSet(PlayerAuthInputFlags::NUMBER_OF_FLAGS);
		$flags->set(PlayerAuthInputFlags::SPRINTING, $this->sprinting);
		$flags->set(PlayerAuthInputFlags::SNEAKING, $this->sneaking);
		if($actionFlag !== null){
			$flags->set($actionFlag, true);
		}

		// InGamePacketHandler uses the eye position and rotation directly and does not read the move vector.
		return PlayerAuthInputPacket::create(
			$move->position, $move->pitch, $move->yaw, $move->headYaw,
			0.0, 0.0, $flags, $this->inputMode, PlayMode::NORMAL, InteractionMode::CROSSHAIR,
			null, new Vector2($move->pitch, $move->yaw), $this->nextTick(), Vector3::zero(),
			null, null, null, null, 0.0, 0.0, Vector3::zero(), new Vector2(0.0, 0.0)
		);
	}

	/** The first movement near the teleport target (or any after the timeout) is reported at the target itself. */
	private function acknowledgeTeleport(MovePlayerPacket113 $packet) : ?MovePlayerPacket113{
		$target = $this->teleport;
		if($target === null || !is_finite($packet->position->x) || !is_finite($packet->position->y) || !is_finite($packet->position->z)){
			return null;
		}
		if($packet->position->distanceSquared($target) > self::TELEPORT_ACK_DISTANCE_SQUARED &&
			($this->clock)() - $this->teleportAt < self::TELEPORT_ACK_TIMEOUT_NANOS){
			return null;
		}
		$this->teleport = null;
		$acknowledged = clone $packet;
		$acknowledged->position = $target;
		return $acknowledged;
	}

	private function nextTick() : int{
		$now = ($this->clock)();
		if($this->origin < 0){
			$this->origin = $now - self::TICK_NANOS;
		}
		return $this->tick = max($this->tick, intdiv($now - $this->origin, self::TICK_NANOS));
	}
}
