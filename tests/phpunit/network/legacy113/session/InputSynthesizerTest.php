<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\session;

use PHPUnit\Framework\TestCase;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\legacy\v113\protocol\MovePlayerPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\PlayerActionPacket113;
use pocketmine\network\mcpe\protocol\types\InputMode;

final class InputSynthesizerTest extends TestCase{
	private int $now = 1_000_000_000_000;

	private function move() : MovePlayerPacket113{
		$packet = new MovePlayerPacket113();
		$packet->position = new Vector3(0, 65.62, 0);
		$packet->pitch = $packet->yaw = $packet->headYaw = 0.0;
		return $packet;
	}

	public function testTickFollowsRealTimeNotPacketCount() : void{
		$synthesizer = new InputSynthesizer(fn() : int => $this->now);
		self::assertSame(1, $synthesizer->move($this->move())->getTick());

		// Actions in the same 50 ms interval do not push the tick ahead of real time.
		self::assertSame(1, $synthesizer->action(PlayerActionPacket113::ACTION_JUMP)?->getTick());
		self::assertSame(1, $synthesizer->action(PlayerActionPacket113::ACTION_START_SPRINT)?->getTick());
		foreach($synthesizer->missedSwing() as $input){
			self::assertSame(1, $input->getTick());
		}

		$this->now += 50_000_000;
		self::assertSame(2, $synthesizer->move($this->move())->getTick());

		// Standing still sends nothing; the next move lands on the real tick, not the next counter value.
		$this->now += 1_000_000_000;
		self::assertSame(22, $synthesizer->move($this->move())->getTick());
	}

	public function testTickNeverDecreases() : void{
		$synthesizer = new InputSynthesizer(fn() : int => $this->now);
		$synthesizer->move($this->move());
		$this->now += 200_000_000;
		self::assertSame(5, $synthesizer->move($this->move())->getTick());
		$this->now -= 100_000_000;
		self::assertSame(5, $synthesizer->move($this->move())->getTick());
	}

	public function testInputModeComesFromClientData() : void{
		$synthesizer = new InputSynthesizer(fn() : int => $this->now);
		self::assertSame(InputMode::MOUSE_KEYBOARD, $synthesizer->move($this->move())->getInputMode());
		$synthesizer->setInputMode(InputMode::TOUCHSCREEN);
		self::assertSame(InputMode::TOUCHSCREEN, $synthesizer->move($this->move())->getInputMode());
	}

	private function moveTo(float $x, float $y, float $z) : MovePlayerPacket113{
		$packet = $this->move();
		$packet->position = new Vector3($x, $y, $z);
		return $packet;
	}

	public function testTeleportIsAcknowledgedAfterClientPushesItselfOut() : void{
		$synthesizer = new InputSynthesizer(fn() : int => $this->now);
		$target = new Vector3(595.9, 74.6, 445.2);
		$synthesizer->teleported($target);
		// Pre-teleport movement still in flight is reported as it is: the core ignores it.
		self::assertEquals(new Vector3(538.9, 75.2, 417.6), $synthesizer->move($this->moveTo(538.9, 75.2, 417.6))->getPosition());
		// The client landed in the block and pushed itself 1.2 blocks up: reported at the target, which the core accepts.
		self::assertEquals($target, $synthesizer->move($this->moveTo(595.3, 75.8, 445.6))->getPosition());
		// Afterwards movement is reported as it is.
		self::assertEquals(new Vector3(595.3, 75.9, 445.6), $synthesizer->move($this->moveTo(595.3, 75.9, 445.6))->getPosition());
	}

	public function testTeleportAcknowledgedAfterTimeout() : void{
		$synthesizer = new InputSynthesizer(fn() : int => $this->now);
		$target = new Vector3(0.5, 66, 0.5);
		$synthesizer->teleported($target);
		$this->now += 2_000_000_000;
		self::assertEquals($target, $synthesizer->move($this->moveTo(100, 66, 100))->getPosition());
	}
}
