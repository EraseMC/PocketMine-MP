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
use pocketmine\network\mcpe\legacy\v113\protocol\AddPlayerPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\AnimatePacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\EntityEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MobArmorEquipmentPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MobEquipmentPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MoveEntityPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\PlayerListPacket113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\ActorEventPacket;
use pocketmine\network\mcpe\protocol\AddPlayerPacket;
use pocketmine\network\mcpe\protocol\AnimatePacket;
use pocketmine\network\mcpe\protocol\MobArmorEquipmentPacket;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\network\mcpe\protocol\MoveActorDeltaPacket;
use pocketmine\network\mcpe\protocol\PlayerListPacket;
use pocketmine\network\mcpe\protocol\types\AbilitiesData;
use pocketmine\network\mcpe\protocol\types\ActorEvent;
use pocketmine\network\mcpe\protocol\types\command\CommandPermissions;
use pocketmine\network\mcpe\protocol\types\inventory\ContainerIds;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStack;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStackWrapper;
use pocketmine\network\mcpe\protocol\types\PlayerListEntry;
use pocketmine\network\mcpe\protocol\types\PlayerPermissions;
use pocketmine\network\mcpe\protocol\types\skin\SkinData;
use pocketmine\network\mcpe\protocol\types\skin\SkinImage;
use Ramsey\Uuid\Uuid;
use function array_map;
use function str_repeat;

final class PlayerTranslatorTest extends TestCase{
	public function testExistingListEntrySuppliesSkinBeforeAddPlayer() : void{
		$session = new Legacy113Session($this->createMock(NetworkSession::class));
		$spawn = $this->createSpawn();
		$skin = str_repeat("\x10\x20\x30\xff", 64 * 32);
		$removed = Uuid::uuid4();
		$list = $this->createMock(PlayerListPacket::class);
		$list->method("getEntries")->willReturn([
			PlayerListEntry::createAdditionEntry($spawn->uuid, 102, "Player", new SkinData("classic", "", "", new SkinImage(32, 64, $skin))),
			PlayerListEntry::createRemovalEntry($removed),
		]);

		$downgrade = TranslatorRegistry::default()->getDowngrader(PlayerListPacket::class);
		self::assertNotNull($downgrade);
		$buffers = array_map($session->encodePacket(...), $downgrade($list, $session));
		self::assertCount(2, $buffers);
		$add = new PlayerListPacket113();
		$add->decode(new ByteBufferReader($buffers[0]));
		self::assertSame(PlayerListPacket113::TYPE_ADD, $add->action);
		self::assertTrue($spawn->uuid->equals($add->entries[0]->uuid));
		self::assertSame(102, $add->entries[0]->entityUniqueId);
		$entrySkin = $add->entries[0]->skin;
		self::assertNotNull($entrySkin);
		self::assertSame("classic", $entrySkin->skinId);
		self::assertSame($skin, $entrySkin->rgba);

		$remove = new PlayerListPacket113();
		$remove->decode(new ByteBufferReader($buffers[1]));
		self::assertSame(PlayerListPacket113::TYPE_REMOVE, $remove->action);
		self::assertTrue($removed->equals($remove->entries[0]->uuid));

		$buffers = $session->encode($spawn);
		self::assertCount(1, $buffers);
		$legacySpawn = new AddPlayerPacket113();
		$legacySpawn->decode(new ByteBufferReader($buffers[0]));
		self::assertSame(102, $legacySpawn->entityUniqueId);
		self::assertSame(7, $legacySpawn->entityRuntimeId);
		self::assertEquals($spawn->position, $legacySpawn->position);
		self::assertSame(32.0, $legacySpawn->headYaw);
		self::assertSame(21.0, $legacySpawn->yaw);
		self::assertSame(276, $legacySpawn->heldItem->id);

		[$buffer] = $session->encode(MoveActorDeltaPacket::create(7, 1.0, null, null, null, null, null, true, false, false, false, 0));
		// Other players move as entities so that the 1.1 client interpolates them.
		$move = new MoveEntityPacket113();
		$move->decode(new ByteBufferReader($buffer));
		self::assertEqualsWithDelta(5.621, $move->position->y, 0.00001);
		self::assertEqualsWithDelta(10.0, $move->pitch, 360 / 256);
		self::assertEqualsWithDelta(32.0, $move->headYaw, 360 / 256);
		self::assertEqualsWithDelta(21.0, $move->yaw, 360 / 256);
		self::assertTrue($move->onGround);

		$ironSword = ItemStackWrapper::legacy(new ItemStack(267, 0, 1, 0, ""));
		[$buffer] = $session->encode(MobEquipmentPacket::create(7, $ironSword, 3, 3, ContainerIds::INVENTORY));
		$equipment = new MobEquipmentPacket113();
		$equipment->decode(new ByteBufferReader($buffer));
		self::assertSame([7, 267, 3], [$equipment->entityRuntimeId, $equipment->item->id, $equipment->hotbarSlot]);

		$helmet = ItemStackWrapper::legacy(new ItemStack(310, 0, 1, 0, ""));
		$air = ItemStackWrapper::legacy(ItemStack::null());
		[$buffer] = $session->encode(MobArmorEquipmentPacket::create(7, $helmet, $air, $air, $air, $air));
		$armor = new MobArmorEquipmentPacket113();
		$armor->decode(new ByteBufferReader($buffer));
		self::assertSame([7, 310, 0, 0, 0], [$armor->entityRuntimeId, $armor->helmet->id, $armor->chest->id, $armor->legs->id, $armor->boots->id]);
	}

	public function testPlayerOutsideListReceivesTemporarySkinEntry() : void{
		$session = new Legacy113Session($this->createMock(NetworkSession::class));
		$buffers = $session->encode($this->createSpawn());
		self::assertCount(3, $buffers);
		$listAdd = new PlayerListPacket113();
		$listAdd->decode(new ByteBufferReader($buffers[0]));
		$spawn = new AddPlayerPacket113();
		$spawn->decode(new ByteBufferReader($buffers[1]));
		$listRemove = new PlayerListPacket113();
		$listRemove->decode(new ByteBufferReader($buffers[2]));

		self::assertSame(PlayerListPacket113::TYPE_ADD, $listAdd->action);
		self::assertSame(PlayerListPacket113::TYPE_REMOVE, $listRemove->action);
		self::assertTrue($spawn->uuid->equals($listAdd->entries[0]->uuid));
		self::assertTrue($spawn->uuid->equals($listRemove->entries[0]->uuid));
	}

	public function testAnimationsAndHurtFeedback() : void{
		$session = new Legacy113Session($this->createMock(NetworkSession::class));
		$registry = TranslatorRegistry::default();
		$upgrade = $registry->getUpgrader(AnimatePacket113::class);
		self::assertNotNull($upgrade);
		[$stopSleep] = $upgrade(AnimatePacket113::create(AnimatePacket113::ACTION_STOP_SLEEP, 7, 0), $session);
		self::assertInstanceOf(AnimatePacket::class, $stopSleep);
		self::assertSame(AnimatePacket::ACTION_STOP_SLEEP, $stopSleep->action);

		[$buffer] = $session->encode(AnimatePacket::create(7, AnimatePacket::ACTION_CRITICAL_HIT));
		$critical = new AnimatePacket113();
		$critical->decode(new ByteBufferReader($buffer));
		self::assertSame(AnimatePacket113::ACTION_CRITICAL_HIT, $critical->action);
		self::assertSame([], $session->encode(AnimatePacket::create(7, 127)));

		[$buffer] = $session->encode(ActorEventPacket::create(7, ActorEvent::HURT_ANIMATION, 0, null));
		$hurt = new EntityEventPacket113();
		$hurt->decode(new ByteBufferReader($buffer));
		self::assertSame(EntityEventPacket113::HURT_ANIMATION, $hurt->event);
		self::assertSame(7, $hurt->entityRuntimeId);
	}

	private function createSpawn() : AddPlayerPacket{
		$packet = new AddPlayerPacket();
		$packet->uuid = Uuid::uuid4();
		$packet->username = "Player";
		$packet->actorRuntimeId = 7;
		$packet->position = new Vector3(3.0, 4.0, 5.0);
		$packet->motion = new Vector3(0.25, 0.5, 0.75);
		$packet->pitch = 10.0;
		$packet->yaw = 21.0;
		$packet->headYaw = 32.0;
		$packet->item = ItemStackWrapper::legacy(new ItemStack(276, 0, 1, 0, ""));
		$packet->abilities = new AbilitiesData(CommandPermissions::NORMAL, PlayerPermissions::VISITOR, 102, []);
		return $packet;
	}
}
