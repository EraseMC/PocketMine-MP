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
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\legacy\v113\protocol\MoveEntityPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MovePlayerPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\PlayerActionPacket113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\MoveActorAbsolutePacket;
use pocketmine\network\mcpe\protocol\MoveActorDeltaPacket;
use pocketmine\network\mcpe\protocol\MovePlayerPacket;
use pocketmine\network\mcpe\protocol\PlayerAuthInputPacket;
use pocketmine\network\mcpe\protocol\RemoveActorPacket;
use pocketmine\network\mcpe\protocol\ServerboundPacket;
use pocketmine\network\mcpe\protocol\SetLocalPlayerAsInitializedPacket;
use pocketmine\network\mcpe\protocol\types\BlockPosition;
use pocketmine\network\mcpe\protocol\types\InputMode;
use pocketmine\network\mcpe\protocol\types\InteractionMode;
use pocketmine\network\mcpe\protocol\types\MovePlayerTeleportData;
use pocketmine\network\mcpe\protocol\types\PlayerAuthInputFlags as Flags;
use pocketmine\network\mcpe\protocol\types\PlayMode;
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
		foreach($expectedFlags as $index => $expected){
			$input = $received[$index + 1];
			self::assertInstanceOf(PlayerAuthInputPacket::class, $input);
			self::assertEquals($position, $input->getPosition());
			self::assertSame(12.5, $input->getPitch());
			self::assertSame(23.0, $input->getYaw());
			self::assertSame(34.0, $input->getHeadYaw());
			self::assertSame($index + 1, $input->getTick());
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
		$playerMove = new MovePlayerPacket113();
		$playerMove->decode(new ByteBufferReader($buffer));
		self::assertSame([-13.0, 14.0, 27.0], [$playerMove->position->x, $playerMove->position->y, $playerMove->position->z]);
		self::assertSame([10.0, 30.0, 65.0], [$playerMove->pitch, $playerMove->yaw, $playerMove->headYaw]);
		self::assertSame(MovePlayerPacket113::MODE_NORMAL, $playerMove->mode);
		self::assertFalse($playerMove->onGround);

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
			self::assertEquals($position, $out->position);
			self::assertSame($teleportData?->getCause() ?? 0, $out->cause);
			self::assertSame($teleportData?->getSourceActorType() ?? 0, $out->sourceType);
		}
	}
}
