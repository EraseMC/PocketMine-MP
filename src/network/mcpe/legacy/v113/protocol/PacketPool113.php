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

final class PacketPool113{
	/** @var array<int, Packet113> */
	private array $prototypes = [];

	public function __construct(){
		foreach([
			new LoginPacket113(),
			new PlayStatusPacket113(),
			new ServerToClientHandshakePacket113(),
			new ClientToServerHandshakePacket113(),
			new DisconnectPacket113(),
			new ResourcePacksInfoPacket113(),
			new ResourcePackStackPacket113(),
			new ResourcePackClientResponsePacket113(),
			new TextPacket113(),
			new SetTimePacket113(),
			new StartGamePacket113(),
			new AddPlayerPacket113(),
			new AddEntityPacket113(),
			new RemoveEntityPacket113(),
			new AddItemEntityPacket113(),
			new AddHangingEntityPacket113(),
			new TakeItemEntityPacket113(),
			new MoveEntityPacket113(),
			new MovePlayerPacket113(),
			new RiderJumpPacket113(),
			new RemoveBlockPacket113(),
			new UpdateBlockPacket113(),
			new AddPaintingPacket113(),
			new ExplodePacket113(),
			new LevelSoundEventPacket113(),
			new LevelEventPacket113(),
			new BlockEventPacket113(),
			new EntityEventPacket113(),
			new MobEffectPacket113(),
			new UpdateAttributesPacket113(),
			new MobEquipmentPacket113(),
			new MobArmorEquipmentPacket113(),
			new InteractPacket113(),
			new BlockPickRequestPacket113(),
			new UseItemPacket113(),
			new PlayerActionPacket113(),
			new EntityFallPacket113(),
			new HurtArmorPacket113(),
			new SetEntityDataPacket113(),
			new SetEntityMotionPacket113(),
			new SetEntityLinkPacket113(),
			new SetHealthPacket113(),
			new SetSpawnPositionPacket113(),
			new AnimatePacket113(),
			new RespawnPacket113(),
			new DropItemPacket113(),
			new InventoryActionPacket113(),
			new ContainerOpenPacket113(),
			new ContainerClosePacket113(),
			new ContainerSetSlotPacket113(),
			new ContainerSetDataPacket113(),
			new ContainerSetContentPacket113(),
			new CraftingDataPacket113(),
			new CraftingEventPacket113(),
			new AdventureSettingsPacket113(),
			new BlockEntityDataPacket113(),
			new PlayerInputPacket113(),
			new FullChunkDataPacket113(),
			new SetCommandsEnabledPacket113(),
			new SetDifficultyPacket113(),
			new ChangeDimensionPacket113(),
			new SetPlayerGameTypePacket113(),
			new PlayerListPacket113(),
			new SimpleEventPacket113(),
			new EventPacket113(),
			new SpawnExperienceOrbPacket113(),
			new ClientboundMapItemDataPacket113(),
			new MapInfoRequestPacket113(),
			new RequestChunkRadiusPacket113(),
			new ChunkRadiusUpdatedPacket113(),
			new ItemFrameDropItemPacket113(),
			new ReplaceItemInSlotPacket113(),
			new GameRulesChangedPacket113(),
			new CameraPacket113(),
			new AddItemPacket113(),
			new BossEventPacket113(),
			new ShowCreditsPacket113(),
			new AvailableCommandsPacket113(),
			new CommandStepPacket113(),
			new CommandBlockUpdatePacket113(),
			new UpdateTradePacket113(),
			new UpdateEquipPacket113(),
			new ResourcePackDataInfoPacket113(),
			new ResourcePackChunkDataPacket113(),
			new ResourcePackChunkRequestPacket113(),
			new TransferPacket113(),
			new PlaySoundPacket113(),
			new StopSoundPacket113(),
			new SetTitlePacket113(),
			new AddBehaviorTreePacket113(),
			new StructureBlockUpdatePacket113(),
			new ShowStoreOfferPacket113(),
			new PurchaseReceiptPacket113(),
		] as $packet){
			$this->prototypes[$packet->pid()] = $packet;
		}
	}

	public function getPacket(string $buffer) : ?Packet113{
		$prototype = $buffer === "" ? null : ($this->prototypes[ord($buffer[0])] ?? null);
		return $prototype === null ? null : clone $prototype;
	}
}
