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
use function is_finite;

final class InputSynthesizer{
	private ?MovePlayerPacket113 $lastMove = null;
	private bool $sprinting = false;
	private bool $sneaking = false;
	private bool $sentMissedSwing = false;
	private int $tick = 0;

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

	public function move(MovePlayerPacket113 $packet) : PlayerAuthInputPacket{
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
			0.0, 0.0, $flags, InputMode::MOUSE_KEYBOARD, PlayMode::NORMAL, InteractionMode::CROSSHAIR,
			null, new Vector2($move->pitch, $move->yaw), ++$this->tick, Vector3::zero(),
			null, null, null, null, 0.0, 0.0, Vector3::zero(), new Vector2(0.0, 0.0)
		);
	}
}
