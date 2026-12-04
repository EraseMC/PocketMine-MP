<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\protocol;

use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;
use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\legacy\v113\protocol\types\Attribute113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\Decoration113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\EntityAttribute113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\EntityLink113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\MetadataProperty113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\PackInfo113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\PackRef113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\PlayerListEntry113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\Recipe113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\Skin113;
use pocketmine\network\mcpe\protocol\types\BlockPosition;

final class PacketRoundTripTest extends TestCase{
	/** @return \Generator<string, array{int, Packet113}> */
	public static function packets() : \Generator{
		$packet = new LoginPacket113();
		$packet->protocol = 113;
		$packet->gameEdition = 21;
		$packet->chainJson = "chainJson";
		$packet->clientDataJwt = "clientDataJwt";
		yield "Login" => [0x01, $packet];

		yield "PlayStatus" => [0x02, PlayStatusPacket113::create(113)];

		yield "ServerToClientHandshake" => [0x03, ServerToClientHandshakePacket113::create("publicKey", "token")];

		$packet = new ClientToServerHandshakePacket113();
		yield "ClientToServerHandshake" => [0x04, $packet];

		yield "Disconnect 0" => [0x05, DisconnectPacket113::create(false, "message")];

		yield "Disconnect 1" => [0x05, DisconnectPacket113::create(true, "")];

		yield "ResourcePacksInfo" => [0x06, ResourcePacksInfoPacket113::create(true, [new PackInfo113("wire", "wire", 9876543210, "wire")], [new PackInfo113("wire", "wire", 9876543210, "wire")])];

		yield "ResourcePackStack" => [0x07, ResourcePackStackPacket113::create(true, [new PackRef113("wire", "wire")], [new PackRef113("wire", "wire")])];

		$packet = new ResourcePackClientResponsePacket113();
		$packet->status = 20;
		$packet->packIds = ["wire"];
		yield "ResourcePackClientResponse" => [0x08, $packet];

		yield "Text 0" => [0x09, TextPacket113::create(
			type: 0,
			source: "",
			message: "message",
			parameters: [],
		)];

		yield "Text 1" => [0x09, TextPacket113::create(
			type: 1,
			source: "source",
			message: "message",
			parameters: [],
		)];

		yield "Text 2" => [0x09, TextPacket113::create(
			type: 2,
			source: "",
			message: "message",
			parameters: ["wire"],
		)];

		yield "Text 3" => [0x09, TextPacket113::create(
			type: 3,
			source: "source",
			message: "message",
			parameters: [],
		)];

		yield "Text 4" => [0x09, TextPacket113::create(
			type: 4,
			source: "",
			message: "message",
			parameters: [],
		)];

		yield "Text 5" => [0x09, TextPacket113::create(
			type: 5,
			source: "",
			message: "message",
			parameters: [],
		)];

		yield "Text 6" => [0x09, TextPacket113::create(
			type: 6,
			source: "source",
			message: "message",
			parameters: [],
		)];

		yield "Text 7" => [0x09, TextPacket113::create(
			type: 7,
			source: "source",
			message: "message",
			parameters: [],
		)];

		yield "SetTime" => [0x0a, SetTimePacket113::create(-79)];

		yield "StartGame" => [0x0b, StartGamePacket113::create(
			entityUniqueId: -9876543210,
			entityRuntimeId: 9987654321,
			playerMode: -81,
			position: new Vector3(1.25, -2.5, 0.125),
			pitch: 5.25,
			yaw: 6.25,
			seed: -85,
			dimension: -86,
			generator: -87,
			worldMode: -88,
			difficulty: -89,
			spawn: new BlockPosition(-3, 201, 77),
			achievementsDisabled: true,
			dayCycleStopTime: -92,
			edu: true,
			rain: 16.25,
			lightning: 17.25,
			commands: true,
			texturePacksRequired: true,
			gameRules: ["a" => true, "b" => 201, "c" => 1.5],
			levelId: "levelId",
			worldName: "worldName",
			premiumTemplateId: "premiumTemplateId",
			unknown: true,
			tick: 9876543210,
		)];

		yield "AddPlayer" => [0x0c, AddPlayerPacket113::create(
			uuid: Uuid::fromString("00112233-4455-6677-8899-aabbccddeeff"),
			name: "name",
			entityUniqueId: -9876543210,
			entityRuntimeId: 9987654321,
			position: new Vector3(1.25, -2.5, 0.125),
			velocity: new Vector3(1.25, -2.5, 0.125),
			pitch: 7.25,
			headYaw: 8.25,
			yaw: 9.25,
			heldItem: new ItemStack113(258, -1, 4, "\x0a\x00"),
			metadata: [7 => new MetadataProperty113(5, new ItemStack113(35, 4, 3))],
		)];

		yield "AddEntity" => [0x0d, AddEntityPacket113::create(
			entityUniqueId: -9876543210,
			entityRuntimeId: 9987654321,
			type: 22,
			position: new Vector3(1.25, -2.5, 0.125),
			velocity: new Vector3(1.25, -2.5, 0.125),
			pitch: 6.25,
			yaw: 7.25,
			attributes: [new EntityAttribute113("wire", 1.25, 1.25, 1.25)],
			metadata: [7 => new MetadataProperty113(5, new ItemStack113(35, 4, 3))],
			links: [new EntityLink113(-9876543210, -9876543210, 19)],
		)];

		yield "RemoveEntity" => [0x0e, RemoveEntityPacket113::create(-9876543210)];

		yield "AddItemEntity" => [0x0f, AddItemEntityPacket113::create(
			entityUniqueId: -9876543210,
			entityRuntimeId: 9987654321,
			item: new ItemStack113(258, -1, 4, "\x0a\x00"),
			position: new Vector3(1.25, -2.5, 0.125),
			velocity: new Vector3(1.25, -2.5, 0.125),
			metadata: [7 => new MetadataProperty113(5, new ItemStack113(35, 4, 3))],
		)];

		yield "AddHangingEntity" => [0x10, AddHangingEntityPacket113::create(
			entityUniqueId: -9876543210,
			entityRuntimeId: 9987654321,
			position: new BlockPosition(-3, 201, 77),
			unknown: -82,
		)];

		yield "TakeItemEntity" => [0x11, TakeItemEntityPacket113::create(9987654321, 9987654321)];

		yield "MoveEntity" => [0x12, MoveEntityPacket113::create(
			entityRuntimeId: 9987654321,
			position: new Vector3(1.25, -2.5, 0.125),
			pitch: 91.40625,
			headYaw: 91.40625,
			yaw: 91.40625,
			onGround: true,
			teleported: true,
		)];

		yield "MovePlayer 0" => [0x13, MovePlayerPacket113::create(
			entityRuntimeId: 9987654321,
			position: new Vector3(1.25, -2.5, 0.125),
			pitch: 3.25,
			yaw: 4.25,
			headYaw: 5.25,
			mode: 0,
			onGround: true,
			riding: 9987654321,
			cause: 0,
			sourceType: 0,
		)];

		yield "MovePlayer 2" => [0x13, MovePlayerPacket113::create(
			entityRuntimeId: 9987654321,
			position: new Vector3(1.25, -2.5, 0.125),
			pitch: 3.25,
			yaw: 4.25,
			headYaw: 5.25,
			mode: 2,
			onGround: true,
			riding: 9987654321,
			cause: -120001,
			sourceType: -120001,
		)];

		$packet = new RiderJumpPacket113();
		$packet->jump = -79;
		yield "RiderJump" => [0x14, $packet];

		$packet = new RemoveBlockPacket113();
		$packet->position = new BlockPosition(-3, 201, 77);
		yield "RemoveBlock" => [0x15, $packet];

		yield "UpdateBlock" => [0x16, UpdateBlockPacket113::create(new BlockPosition(-3, 201, 77), 21, 22)];

		yield "AddPainting" => [0x17, AddPaintingPacket113::create(
			entityUniqueId: -9876543210,
			entityRuntimeId: 9987654321,
			position: new BlockPosition(-3, 201, 77),
			direction: -82,
			title: "title",
		)];

		yield "Explode" => [0x18, ExplodePacket113::create(new Vector3(1.25, -2.5, 0.125), -80, [new BlockPosition(-3, -201, 77)])];

		yield "LevelSoundEvent" => [0x19, LevelSoundEventPacket113::create(
			sound: 20,
			position: new Vector3(1.25, -2.5, 0.125),
			extraData: -81,
			pitch: -82,
			unknown: true,
			disableRelativeVolume: true,
		)];

		yield "LevelEvent" => [0x1a, LevelEventPacket113::create(-79, new Vector3(1.25, -2.5, 0.125), -81)];

		yield "BlockEvent" => [0x1b, BlockEventPacket113::create(new BlockPosition(-3, 201, 77), -80, -81)];

		yield "EntityEvent" => [0x1c, EntityEventPacket113::create(9987654321, 21, -81)];

		yield "MobEffect" => [0x1d, MobEffectPacket113::create(
			entityRuntimeId: 9987654321,
			event: 21,
			effect: -81,
			amplifier: -82,
			particles: true,
			duration: -84,
		)];

		yield "UpdateAttributes" => [0x1e, UpdateAttributesPacket113::create(9987654321, [new Attribute113(1.25, 1.25, 1.25, 1.25, "wire")])];

		yield "MobEquipment" => [0x1f, MobEquipmentPacket113::create(
			entityRuntimeId: 9987654321,
			item: new ItemStack113(258, -1, 4, "\x0a\x00"),
			inventorySlot: 22,
			hotbarSlot: 23,
			windowId: 24,
		)];

		yield "MobArmorEquipment" => [0x20, MobArmorEquipmentPacket113::create(
			entityRuntimeId: 9987654321,
			helmet: new ItemStack113(258, -1, 4, "\x0a\x00"),
			chest: new ItemStack113(258, -1, 4, "\x0a\x00"),
			legs: new ItemStack113(258, -1, 4, "\x0a\x00"),
			boots: new ItemStack113(258, -1, 4, "\x0a\x00"),
		)];

		$packet = new InteractPacket113();
		$packet->action = 20;
		$packet->target = 9987654321;
		yield "Interact" => [0x21, $packet];

		$packet = new BlockPickRequestPacket113();
		$packet->position = new BlockPosition(-3, -201, 77);
		$packet->hotbarSlot = 21;
		yield "BlockPickRequest" => [0x22, $packet];

		$packet = new UseItemPacket113();
		$packet->position = new BlockPosition(-3, 201, 77);
		$packet->blockId = 21;
		$packet->face = -81;
		$packet->click = new Vector3(1.25, -2.5, 0.125);
		$packet->playerPosition = new Vector3(1.25, -2.5, 0.125);
		$packet->slot = -84;
		$packet->item = new ItemStack113(258, -1, 4, "\x0a\x00");
		yield "UseItem" => [0x23, $packet];

		$packet = new PlayerActionPacket113();
		$packet->entityRuntimeId = 9987654321;
		$packet->action = -80;
		$packet->position = new BlockPosition(-3, 201, 77);
		$packet->face = -82;
		yield "PlayerAction" => [0x24, $packet];

		$packet = new EntityFallPacket113();
		$packet->entityRuntimeId = 9987654321;
		$packet->fallDistance = 2.25;
		$packet->unknown = true;
		yield "EntityFall" => [0x25, $packet];

		yield "HurtArmor" => [0x26, HurtArmorPacket113::create(-79)];

		yield "SetEntityData" => [0x27, SetEntityDataPacket113::create(9987654321, [7 => new MetadataProperty113(5, new ItemStack113(35, 4, 3))])];

		yield "SetEntityMotion" => [0x28, SetEntityMotionPacket113::create(9987654321, new Vector3(1.25, -2.5, 0.125))];

		yield "SetEntityLink" => [0x29, SetEntityLinkPacket113::create(-9876543210, -9876543210, 22)];

		yield "SetHealth" => [0x2a, SetHealthPacket113::create(-79)];

		yield "SetSpawnPosition" => [0x2b, SetSpawnPositionPacket113::create(-79, new BlockPosition(-3, 201, 77), true)];

		yield "Animate 1" => [0x2c, AnimatePacket113::create(1, 9987654321, 0.0)];

		yield "Animate 128" => [0x2c, AnimatePacket113::create(128, 9987654321, 3.25)];

		yield "Respawn" => [0x2d, RespawnPacket113::create(new Vector3(1.25, -2.5, 0.125))];

		$packet = new DropItemPacket113();
		$packet->type = 20;
		$packet->item = new ItemStack113(258, -1, 4, "\x0a\x00");
		yield "DropItem" => [0x2e, $packet];

		yield "InventoryAction" => [0x2f, InventoryActionPacket113::create(
			actionId: 20,
			item: new ItemStack113(258, -1, 4, "\x0a\x00"),
			enchantId: -81,
			enchantLevel: -82,
		)];

		yield "ContainerOpen" => [0x30, ContainerOpenPacket113::create(
			windowId: 20,
			type: -1,
			position: new BlockPosition(-3, 201, 77),
			entityUniqueId: -9876543210,
		)];

		yield "ContainerClose" => [0x31, ContainerClosePacket113::create(20)];

		yield "ContainerSetSlot" => [0x32, ContainerSetSlotPacket113::create(
			windowId: 20,
			slot: -80,
			hotbarSlot: -81,
			item: new ItemStack113(258, -1, 4, "\x0a\x00"),
			selectSlot: 24,
		)];

		yield "ContainerSetData" => [0x33, ContainerSetDataPacket113::create(20, -80, -81)];

		yield "ContainerSetContent" => [0x34, ContainerSetContentPacket113::create(
			windowId: 20,
			target: -9876543210,
			slots: [new ItemStack113(258, -1, 4, "\x0a\x00")],
			hotbar: [-79],
		)];

		yield "CraftingData 0" => [0x35, CraftingDataPacket113::create([new Recipe113(0, [new ItemStack113(258, -1, 4, "\x0a\x00")], [new ItemStack113(258, -1, 4, "\x0a\x00")], Uuid::fromString("00112233-4455-6677-8899-aabbccddeeff"))], true)];

		yield "CraftingData 1" => [0x35, CraftingDataPacket113::create([new Recipe113(1, [new ItemStack113(258, -1, 4, "\x0a\x00")], [new ItemStack113(258, -1, 4, "\x0a\x00")], Uuid::fromString("00112233-4455-6677-8899-aabbccddeeff"), 1, 1)], true)];

		yield "CraftingData 2" => [0x35, CraftingDataPacket113::create([new Recipe113(2, output: [new ItemStack113(258, -1, 4, "\x0a\x00")], inputId: 71)], true)];

		yield "CraftingData 3" => [0x35, CraftingDataPacket113::create([new Recipe113(3, output: [new ItemStack113(258, -1, 4, "\x0a\x00")], inputId: 71, inputDamage: 7)], true)];

		yield "CraftingData 4" => [0x35, CraftingDataPacket113::create([new Recipe113(4, uuid: Uuid::fromString("00112233-4455-6677-8899-aabbccddeeff"))], true)];

		yield "CraftingData 5" => [0x35, CraftingDataPacket113::create([new Recipe113(5, [new ItemStack113(258, -1, 4, "\x0a\x00")], [new ItemStack113(258, -1, 4, "\x0a\x00")], Uuid::fromString("00112233-4455-6677-8899-aabbccddeeff"))], true)];

		$packet = new CraftingEventPacket113();
		$packet->windowId = 20;
		$packet->type = -80;
		$packet->recipe = Uuid::fromString("00112233-4455-6677-8899-aabbccddeeff");
		$packet->input = [new ItemStack113(258, -1, 4, "\x0a\x00")];
		$packet->output = [new ItemStack113(258, -1, 4, "\x0a\x00")];
		yield "CraftingEvent" => [0x36, $packet];

		yield "AdventureSettings" => [0x37, AdventureSettingsPacket113::create(20, 21)];

		yield "BlockEntityData" => [0x38, BlockEntityDataPacket113::create(new BlockPosition(-3, 201, 77), "\xff\x00")];

		$packet = new PlayerInputPacket113();
		$packet->motionX = 1.25;
		$packet->motionY = 2.25;
		$packet->unknown1 = true;
		$packet->unknown2 = true;
		yield "PlayerInput" => [0x39, $packet];

		yield "FullChunkData" => [0x3a, FullChunkDataPacket113::create(-79, -80, "data")];

		yield "SetCommandsEnabled" => [0x3b, SetCommandsEnabledPacket113::create(true)];

		yield "SetDifficulty" => [0x3c, SetDifficultyPacket113::create(20)];

		yield "ChangeDimension" => [0x3d, ChangeDimensionPacket113::create(-79, new Vector3(1.25, -2.5, 0.125), true)];

		yield "SetPlayerGameType" => [0x3e, SetPlayerGameTypePacket113::create(-79)];

		yield "PlayerList 0" => [0x3f, PlayerListPacket113::create(0, [new PlayerListEntry113(Uuid::fromString("00112233-4455-6677-8899-aabbccddeeff"), -271, "name", new Skin113("wire", str_repeat("x", 8192)))])];

		yield "PlayerList 1" => [0x3f, PlayerListPacket113::create(1, [new PlayerListEntry113(Uuid::fromString("00112233-4455-6677-8899-aabbccddeeff"))])];

		yield "SimpleEvent" => [0x40, SimpleEventPacket113::create(42001)];

		yield "Event" => [0x41, EventPacket113::create(
			player: 9987654321,
			eventData: -80,
			type: 22,
			tail: "\xff\x00",
		)];

		yield "SpawnExperienceOrb" => [0x42, SpawnExperienceOrbPacket113::create(new Vector3(1.25, -2.5, 0.125), -80)];

		yield "ClientboundMapItemData 0" => [0x43, ClientboundMapItemDataPacket113::create(
			mapId: -9876543210,
			flags: 0,
			entityIds: [],
			scale: 0,
			decorations: [],
			width: 0,
			height: 0,
			xOffset: 0,
			yOffset: 0,
			colors: [],
		)];

		yield "ClientboundMapItemData 2" => [0x43, ClientboundMapItemDataPacket113::create(
			mapId: -9876543210,
			flags: 2,
			entityIds: [],
			scale: 23,
			decorations: [],
			width: 2,
			height: 1,
			xOffset: -86,
			yOffset: -87,
			colors: [254, 0xffffffff],
		)];

		yield "ClientboundMapItemData 4" => [0x43, ClientboundMapItemDataPacket113::create(
			mapId: -9876543210,
			flags: 4,
			entityIds: [],
			scale: 23,
			decorations: [new Decoration113(-79, 19, 19, "wire", 3000000001)],
			width: 0,
			height: 0,
			xOffset: 0,
			yOffset: 0,
			colors: [],
		)];

		yield "ClientboundMapItemData 8" => [0x43, ClientboundMapItemDataPacket113::create(
			mapId: -9876543210,
			flags: 8,
			entityIds: [-9876543210],
			scale: 0,
			decorations: [],
			width: 0,
			height: 0,
			xOffset: 0,
			yOffset: 0,
			colors: [],
		)];

		yield "ClientboundMapItemData 14" => [0x43, ClientboundMapItemDataPacket113::create(
			mapId: -9876543210,
			flags: 14,
			entityIds: [-9876543210],
			scale: 23,
			decorations: [new Decoration113(-79, 19, 19, "wire", 3000000001)],
			width: 2,
			height: 1,
			xOffset: -86,
			yOffset: -87,
			colors: [254, 0xffffffff],
		)];

		$packet = new MapInfoRequestPacket113();
		$packet->mapId = -9876543210;
		yield "MapInfoRequest" => [0x44, $packet];

		$packet = new RequestChunkRadiusPacket113();
		$packet->radius = -79;
		yield "RequestChunkRadius" => [0x45, $packet];

		yield "ChunkRadiusUpdated" => [0x46, ChunkRadiusUpdatedPacket113::create(-79)];

		$packet = new ItemFrameDropItemPacket113();
		$packet->position = new BlockPosition(-3, 201, 77);
		yield "ItemFrameDropItem" => [0x47, $packet];

		yield "ReplaceItemInSlot" => [0x48, ReplaceItemInSlotPacket113::create(new ItemStack113(258, -1, 4, "\x0a\x00"))];

		yield "GameRulesChanged" => [0x49, GameRulesChangedPacket113::create(["a" => true, "b" => 201, "c" => 1.5])];

		yield "Camera" => [0x4a, CameraPacket113::create(-9876543210, -9876543210)];

		yield "AddItem" => [0x4b, AddItemPacket113::create(new ItemStack113(258, -1, 4, "\x0a\x00"))];

		yield "BossEvent 0" => [0x4c, BossEventPacket113::create(
			boss: -9876543210,
			type: 0,
			title: "title",
			health: 4.25,
			unknown: 42001,
			color: 25,
			overlay: 26,
			player: 0,
		)];

		yield "BossEvent 1" => [0x4c, BossEventPacket113::create(
			boss: -9876543210,
			type: 1,
			title: "",
			health: 0.0,
			unknown: 0,
			color: 0,
			overlay: 0,
			player: -9876543210,
		)];

		yield "BossEvent 2" => [0x4c, BossEventPacket113::create(
			boss: -9876543210,
			type: 2,
			title: "",
			health: 0.0,
			unknown: 0,
			color: 0,
			overlay: 0,
			player: 0,
		)];

		yield "BossEvent 3" => [0x4c, BossEventPacket113::create(
			boss: -9876543210,
			type: 3,
			title: "",
			health: 0.0,
			unknown: 0,
			color: 0,
			overlay: 0,
			player: -9876543210,
		)];

		yield "BossEvent 4" => [0x4c, BossEventPacket113::create(
			boss: -9876543210,
			type: 4,
			title: "",
			health: 4.25,
			unknown: 0,
			color: 0,
			overlay: 0,
			player: 0,
		)];

		yield "BossEvent 5" => [0x4c, BossEventPacket113::create(
			boss: -9876543210,
			type: 5,
			title: "title",
			health: 0.0,
			unknown: 0,
			color: 0,
			overlay: 0,
			player: 0,
		)];

		yield "BossEvent 6" => [0x4c, BossEventPacket113::create(
			boss: -9876543210,
			type: 6,
			title: "",
			health: 0.0,
			unknown: 42001,
			color: 25,
			overlay: 26,
			player: 0,
		)];

		yield "BossEvent 7" => [0x4c, BossEventPacket113::create(
			boss: -9876543210,
			type: 7,
			title: "",
			health: 0.0,
			unknown: 0,
			color: 25,
			overlay: 26,
			player: 0,
		)];

		yield "ShowCredits" => [0x4d, ShowCreditsPacket113::create(9987654321, -80)];

		yield "AvailableCommands" => [0x4e, AvailableCommandsPacket113::create("commandsJson", "unknown")];

		$packet = new CommandStepPacket113();
		$packet->command = "command";
		$packet->overload = "overload";
		$packet->unknown = 22;
		$packet->currentStep = 23;
		$packet->done = true;
		$packet->clientId = 9987654321;
		$packet->inputJson = "inputJson";
		$packet->outputJson = "outputJson";
		$packet->tail = "\xff\x00";
		yield "CommandStep" => [0x4f, $packet];

		$packet = new CommandBlockUpdatePacket113();
		$packet->block = false;
		$packet->position = null;
		$packet->mode = 0;
		$packet->redstone = false;
		$packet->conditional = false;
		$packet->cart = 9987654321;
		$packet->command = "command";
		$packet->lastOutput = "lastOutput";
		$packet->name = "name";
		$packet->trackOutput = true;
		yield "CommandBlockUpdate 0" => [0x50, $packet];

		$packet = new CommandBlockUpdatePacket113();
		$packet->block = true;
		$packet->position = new BlockPosition(-3, 201, 77);
		$packet->mode = 22;
		$packet->redstone = true;
		$packet->conditional = true;
		$packet->cart = 0;
		$packet->command = "command";
		$packet->lastOutput = "lastOutput";
		$packet->name = "name";
		$packet->trackOutput = true;
		yield "CommandBlockUpdate 1" => [0x50, $packet];

		yield "UpdateTrade" => [0x51, UpdateTradePacket113::create(
			windowId: 20,
			windowType: 21,
			unknown1: -81,
			unknown2: -82,
			willing: true,
			trader: -9876543210,
			player: -9876543210,
			displayName: "displayName",
			offers: "\xff\x00",
		)];

		yield "UpdateEquip" => [0x52, UpdateEquipPacket113::create(
			windowId: 20,
			windowType: 21,
			unknown: -81,
			entityUniqueId: -9876543210,
			namedTag: "\xff\x00",
		)];

		yield "ResourcePackDataInfo" => [0x53, ResourcePackDataInfoPacket113::create(
			packId: "packId",
			maxChunkSize: 3000000001,
			chunkCount: 3000000001,
			compressedSize: 9876543210,
			hash: "hash",
		)];

		yield "ResourcePackChunkData" => [0x54, ResourcePackChunkDataPacket113::create(
			packId: "packId",
			chunkIndex: 3000000001,
			progress: 9876543210,
			data: "data\x00",
		)];

		$packet = new ResourcePackChunkRequestPacket113();
		$packet->packId = "packId";
		$packet->chunkIndex = 3000000001;
		yield "ResourcePackChunkRequest" => [0x55, $packet];

		yield "Transfer" => [0x56, TransferPacket113::create("address", 42001)];

		yield "PlaySound" => [0x57, PlaySoundPacket113::create(
			soundName: "soundName",
			positionTimesEight: new BlockPosition(-3, 201, 77),
			volume: 3.25,
			pitch: 4.25,
		)];

		yield "StopSound" => [0x58, StopSoundPacket113::create("soundName", true)];

		yield "SetTitle" => [0x59, SetTitlePacket113::create(
			type: -79,
			text: "text",
			fadeIn: -81,
			stay: -82,
			fadeOut: -83,
		)];

		yield "AddBehaviorTree" => [0x5a, AddBehaviorTreePacket113::create("unknown")];

		$packet = new StructureBlockUpdatePacket113();
		$packet->tail = "\xff\x00";
		yield "StructureBlockUpdate" => [0x5b, $packet];

		yield "ShowStoreOffer" => [0x5c, ShowStoreOfferPacket113::create("offerId")];

		$packet = new PurchaseReceiptPacket113();
		$packet->receipts = ["wire"];
		yield "PurchaseReceipt" => [0x5d, $packet];
	}

	/** @dataProvider packets */
	public function testRoundTrip(int $id, Packet113 $packet) : void{
		$out = new ByteBufferWriter();
		$packet->encode($out);
		$buffer = $out->getData();
		self::assertSame($id, ord($buffer[0]));
		$decoded = (new PacketPool113())->getPacket($buffer);
		self::assertNotNull($decoded);
		self::assertSame($packet::class, $decoded::class);
		$in = new ByteBufferReader($buffer);
		$decoded->decode($in);
		self::assertSame(0, $in->getUnreadLength());
		self::assertEquals($packet, $decoded);
		$out = new ByteBufferWriter();
		$decoded->encode($out);
		self::assertSame($buffer, $out->getData());
	}
}
