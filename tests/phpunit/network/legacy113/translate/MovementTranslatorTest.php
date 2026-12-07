<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\translate;

use pmmp\encoding\ByteBufferReader;
use PHPUnit\Framework\TestCase;
use pocketmine\entity\Human;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\legacy\v113\protocol\MoveEntityPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MovePlayerPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\PlayerActionPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\SetEntityMotionPacket113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\MoveActorAbsolutePacket;
use pocketmine\network\mcpe\protocol\MoveActorDeltaPacket;
use pocketmine\network\mcpe\protocol\MovePlayerPacket;
use pocketmine\network\mcpe\protocol\PlayerAuthInputPacket;
use pocketmine\network\mcpe\protocol\RemoveActorPacket;
use pocketmine\network\mcpe\protocol\ServerboundPacket;
use pocketmine\network\mcpe\protocol\SetActorMotionPacket;
use pocketmine\network\mcpe\protocol\SetLocalPlayerAsInitializedPacket;
use pocketmine\network\mcpe\protocol\types\BlockPosition;
use pocketmine\network\mcpe\protocol\types\InputMode;
use pocketmine\network\mcpe\protocol\types\InteractionMode;
use pocketmine\network\mcpe\protocol\types\MovePlayerTeleportData;
use pocketmine\network\mcpe\protocol\types\PlayerAuthInputFlags as Flags;
use pocketmine\network\mcpe\protocol\types\PlayMode;
use pocketmine\player\Player;
use pocketmine\world\World;
use function in_array;

final class MovementTranslatorTest extends TestCase{
	public function testMovementAndActionPacketsThroughSession() : void{
		$network = $this->createMock(NetworkSession::class);
		$network->method("isConnected")->willReturn(true);
		$received = [];
		$network->expects(self::exactly(8))->method("handleUpgradedPacket")->willReturnCallback(static function(ServerboundPacket $packet) use (&$received) : void{
			$received[] = $packet;
		});
		$session = new Legacy113Session($network);
		$position = new Vector3(3.0, 9.625, -7.0);
		$move = MovePlayerPacket113::create(42, $position, 12.5, 23.0, 34.0, MovePlayerPacket113::MODE_NORMAL, true, 0, 0, 0);
		$playerAction = new PlayerActionPacket113();
		$playerAction->entityRuntimeId = 42;
		$playerAction->position = new BlockPosition(0, 0, 0);

		self::assertFalse($session->isReady());
		$session->handleBuffer($session->encodePacket($move));
		self::assertTrue($session->isReady());
		foreach([
			PlayerActionPacket113::ACTION_START_BREAK,
			PlayerActionPacket113::ACTION_START_SPRINT,
			PlayerActionPacket113::ACTION_START_SNEAK,
			PlayerActionPacket113::ACTION_JUMP,
		] as $action){
			$playerAction->action = $action;
			$session->handleBuffer($session->encodePacket($playerAction));
		}
		$session->handleBuffer($session->encodePacket($move));
		foreach([PlayerActionPacket113::ACTION_STOP_SPRINT, PlayerActionPacket113::ACTION_STOP_SNEAK] as $action){
			$playerAction->action = $action;
			$session->handleBuffer($session->encodePacket($playerAction));
		}

		$initialized = $received[0];
		self::assertInstanceOf(SetLocalPlayerAsInitializedPacket::class, $initialized);
		self::assertSame(42, $initialized->actorRuntimeId);
		$expectedFlags = [
			[],
			[Flags::START_SPRINTING, Flags::SPRINTING],
			[Flags::START_SNEAKING, Flags::SPRINTING, Flags::SNEAKING],
			[Flags::START_JUMPING, Flags::SPRINTING, Flags::SNEAKING],
			[Flags::SPRINTING, Flags::SNEAKING],
			[Flags::STOP_SPRINTING, Flags::SNEAKING],
			[Flags::STOP_SNEAKING],
		];
		$previousTick = 1;
		foreach($expectedFlags as $index => $expected){
			$input = $received[$index + 1];
			self::assertInstanceOf(PlayerAuthInputPacket::class, $input);
			self::assertEquals($position, $input->getPosition());
			self::assertSame(12.5, $input->getPitch());
			self::assertSame(23.0, $input->getYaw());
			self::assertSame(34.0, $input->getHeadYaw());
			self::assertGreaterThanOrEqual($previousTick, $input->getTick());
			$previousTick = $input->getTick();
			self::assertSame(InputMode::MOUSE_KEYBOARD, $input->getInputMode());
			self::assertSame(PlayMode::NORMAL, $input->getPlayMode());
			self::assertSame(InteractionMode::CROSSHAIR, $input->getInteractionMode());

			for($flag = 0; $flag < Flags::NUMBER_OF_FLAGS; ++$flag){
				self::assertSame(in_array($flag, $expected, true), $input->getInputFlags()->get($flag), "tick " . $input->getTick() . ", flag $flag");
			}
		}
	}

	public function testMovementDeltaKeepsUnchangedAxesAndRotation() : void{
		$session = new Legacy113Session($this->createMock(NetworkSession::class));
		$session->getEntityState()->registerPlayer(103, 3);
		foreach([3, 5] as $id){
			$session->encode(MoveActorAbsolutePacket::create($id, new Vector3($id, 14, 27), 10, 20, 30, 0));
		}

		[$buffer] = $session->encode(MoveActorDeltaPacket::create(3, -13.0, null, null, null, 65.0, null, true, false, false, false, 0));
		$playerMove = new MoveEntityPacket113();
		$playerMove->decode(new ByteBufferReader($buffer));
		self::assertSame([-13.0, 14.0, 27.0], [$playerMove->position->x, $playerMove->position->y, $playerMove->position->z]);
		self::assertEqualsWithDelta(10.0, $playerMove->pitch, 360 / 256);
		self::assertEqualsWithDelta(30.0, $playerMove->headYaw, 360 / 256);
		self::assertEqualsWithDelta(65.0, $playerMove->yaw, 360 / 256);
		self::assertFalse($playerMove->teleported);
		self::assertTrue($playerMove->onGround);

		// The preference only applies to remote players found in the viewer's world.
		$session->setLegAnimation(false);
		[$buffer] = $session->encode(MoveActorDeltaPacket::create(3, -12.0, null, null, null, null, null, true, false, false, false, 0));
		$playerMove->decode(new ByteBufferReader($buffer));
		self::assertTrue($playerMove->onGround);
		$session->setLegAnimation(true);

		[$buffer] = $session->encode(MoveActorDeltaPacket::create(5, null, null, 8.0, null, null, null, false, true, false, false, 0));
		$entityMove = new MoveEntityPacket113();
		$entityMove->decode(new ByteBufferReader($buffer));
		self::assertSame([5.0, 14.0, 8.0], [$entityMove->position->x, $entityMove->position->y, $entityMove->position->z]);
		self::assertEqualsWithDelta(30.0, $entityMove->headYaw, 360 / 256);
		self::assertTrue($entityMove->teleported);

		$session->encode(RemoveActorPacket::create(103));
		self::assertFalse($session->getEntityState()->isPlayer(3));
		self::assertSame([], $session->encode(MoveActorDeltaPacket::create(3, 0.0, null, null, null, null, null, false, false, false, false, 0)));
		[$buffer] = $session->encode(MoveActorDeltaPacket::create(3, null, 2.0, 3.0, null, null, null, false, false, false, false, 0));
		$entityMove->decode(new ByteBufferReader($buffer));
		self::assertSame([0.0, 2.0, 3.0], [$entityMove->position->x, $entityMove->position->y, $entityMove->position->z]);
		self::assertSame(0.0, $entityMove->yaw);
	}

	public function testHumanBotKeepsGroundFlagWithInterpolatedMovement() : void{
		$world = $this->createMock(World::class);
		$viewer = $this->createMock(MovementTranslatorTestPlayer::class);
		$viewer->method("getId")->willReturn(1);
		$viewer->method("getWorld")->willReturn($world);
		$bot = $this->createMock(MovementTranslatorTestHuman::class);
		$world->method("getEntity")->willReturnMap([[3, $bot], [4, $this->createMock(MovementTranslatorTestPlayer::class)]]);
		$network = $this->createMock(NetworkSession::class);
		$network->method("getPlayer")->willReturn($viewer);
		$session = new Legacy113Session($network);
		$state = $session->getEntityState();
		$state->registerPlayer(3, 3);
		$state->registerPlayer(4, 4);
		$session->setLegAnimation(false);

		$position = new Vector3(3.0, 68.625, 5.0);
		[$buffer] = $session->encode(MoveActorAbsolutePacket::create(3, $position, 12.5, 23.5, 45.25, MoveActorAbsolutePacket::FLAG_GROUND));
		$move = new MoveEntityPacket113();
		$move->decode(new ByteBufferReader($buffer));
		self::assertEquals($position, $move->position);
		self::assertEqualsWithDelta(12.5, $move->pitch, 360 / 256);
		self::assertEqualsWithDelta(23.5, $move->yaw, 360 / 256);
		self::assertEqualsWithDelta(45.25, $move->headYaw, 360 / 256);
		self::assertTrue($move->onGround);
		self::assertFalse($move->teleported);

		[$buffer] = $session->encode(MoveActorDeltaPacket::create(3, null, 69.0, null, null, null, null, false, false, false, false, 0));
		$move->decode(new ByteBufferReader($buffer));
		self::assertFalse($move->onGround);
		self::assertSame(69.0, $move->position->y);
		self::assertFalse($move->teleported);

		[$buffer] = $session->encode(MoveActorAbsolutePacket::create(4, $position, 0, 0, 0, MoveActorAbsolutePacket::FLAG_GROUND));
		$remote = new MoveEntityPacket113();
		$remote->decode(new ByteBufferReader($buffer));
		self::assertFalse($remote->onGround);
	}

	public function testVelocityIsForwardedForSelfAndProjectilesButNotRemotePlayerModels() : void{
		$viewer = $this->createMock(MovementTranslatorTestPlayer::class);
		$viewer->method("getId")->willReturn(1);
		$network = $this->createMock(NetworkSession::class);
		$network->method("getPlayer")->willReturn($viewer);
		$session = new Legacy113Session($network);
		$state = $session->getEntityState();
		$state->registerPlayer(101, 1);
		$state->registerPlayer(102, 2);
		$state->registerActor(103, 3);
		$state->hideActor(104, 4);
		$velocity = new Vector3(0.25, 0.5, -0.125);

		foreach([2, 4] as $runtimeId){
			self::assertSame([], $session->encode(SetActorMotionPacket::create($runtimeId, $velocity, tick: 0)));
		}
		foreach([1, 3] as $runtimeId){
			[$buffer] = $session->encode(SetActorMotionPacket::create($runtimeId, $velocity, tick: 0));
			$motion = new SetEntityMotionPacket113();
			$motion->decode(new ByteBufferReader($buffer));
			self::assertSame($runtimeId, $motion->entityRuntimeId);
			self::assertEquals($velocity, $motion->velocity);
		}
	}

	public function testExplicitMovePlayerModesAndTeleportData() : void{
		$session = new Legacy113Session($this->createMock(NetworkSession::class));
		$position = new Vector3(2.0, 44.625, 5.0);
		foreach([
			MovePlayerPacket::MODE_NORMAL => MovePlayerPacket113::MODE_NORMAL,
			MovePlayerPacket::MODE_RESET => MovePlayerPacket113::MODE_RESET,
			MovePlayerPacket::MODE_PITCH => MovePlayerPacket113::MODE_PITCH,
			MovePlayerPacket::MODE_TELEPORT => MovePlayerPacket113::MODE_TELEPORT,
		] as $mode => $legacyMode){
			$teleportData = $mode === MovePlayerPacket::MODE_TELEPORT ? new MovePlayerTeleportData(2, 4) : null;
			[$buffer] = $session->encode(MovePlayerPacket::create(7, $position, 25.0, 55.0, 65.0, $mode, true, 0, $teleportData, 0));
			$out = new MovePlayerPacket113();
			$out->decode(new ByteBufferReader($buffer));
			self::assertSame($legacyMode, $out->mode);
			// The 1.1 client reads a teleport as the feet position and adds the eye height itself.
			self::assertEqualsWithDelta($mode === MovePlayerPacket::MODE_TELEPORT ? $position->subtract(0, 1.62, 0) : $position, $out->position, 0.0001);
			self::assertSame($teleportData?->getCause() ?? 0, $out->cause);
			self::assertSame($teleportData?->getSourceActorType() ?? 0, $out->sourceType);
		}
	}
}

class MovementTranslatorTestHuman extends Human{
	public function __destruct(){
		// The mock has no live entity state to dispose.
	}
}

class MovementTranslatorTestPlayer extends Player{
	public function __destruct(){
		// The mock has no live player state to dispose.
	}
}
