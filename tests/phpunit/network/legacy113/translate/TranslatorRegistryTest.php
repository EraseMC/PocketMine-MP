<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\translate;

use PHPUnit\Framework\TestCase;
use pocketmine\network\mcpe\legacy\v113\protocol\CommandStepPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\AnimatePacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerClosePacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetSlotPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\InteractPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\LevelSoundEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MobEquipmentPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MovePlayerPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\PlayerActionPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\RemoveBlockPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\TextPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\UseItemPacket113;
use pocketmine\network\mcpe\protocol\ActorEventPacket;
use pocketmine\network\mcpe\protocol\AddItemActorPacket;
use pocketmine\network\mcpe\protocol\AddPlayerPacket;
use pocketmine\network\mcpe\protocol\AnimatePacket;
use pocketmine\network\mcpe\protocol\AvailableActorIdentifiersPacket;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\BiomeDefinitionListPacket;
use pocketmine\network\mcpe\protocol\BlockActorDataPacket;
use pocketmine\network\mcpe\protocol\BlockEventPacket;
use pocketmine\network\mcpe\protocol\ContainerClosePacket;
use pocketmine\network\mcpe\protocol\CreativeContentPacket;
use pocketmine\network\mcpe\protocol\InventoryContentPacket;
use pocketmine\network\mcpe\protocol\InventorySlotPacket;
use pocketmine\network\mcpe\protocol\LevelEventPacket;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\MobArmorEquipmentPacket;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\network\mcpe\protocol\MoveActorAbsolutePacket;
use pocketmine\network\mcpe\protocol\MoveActorDeltaPacket;
use pocketmine\network\mcpe\protocol\MovePlayerPacket;
use pocketmine\network\mcpe\protocol\NetworkChunkPublisherUpdatePacket;
use pocketmine\network\mcpe\protocol\PlayerListPacket;
use pocketmine\network\mcpe\protocol\RemoveActorPacket;
use pocketmine\network\mcpe\protocol\SetActorDataPacket;
use pocketmine\network\mcpe\protocol\SetActorMotionPacket;
use pocketmine\network\mcpe\protocol\TakeItemActorPacket;
use pocketmine\network\mcpe\protocol\TextPacket;
use pocketmine\network\mcpe\protocol\UpdateBlockPacket;
use pocketmine\network\mcpe\protocol\UpdateBlockSyncedPacket;
use function array_keys;
use function array_merge;
use function array_unique;
use function count;

final class TranslatorRegistryTest extends TestCase{
	public function testGameplayRegistrationsAreCompleteAndUnique() : void{
		$registry = new TranslatorRegistry(Translators::all());
		$registered = array_merge($registry->getUpgradable(), $registry->getDowngradable(), array_keys($registry->getIgnored()), array_keys($registry->getDropped()));
		self::assertCount(count($registered), array_unique($registered));

		foreach([
			MovePlayerPacket113::class, PlayerActionPacket113::class, AnimatePacket113::class, TextPacket113::class,
			InteractPacket113::class, UseItemPacket113::class, ContainerSetSlotPacket113::class, ContainerClosePacket113::class,
			MobEquipmentPacket113::class, RemoveBlockPacket113::class, CommandStepPacket113::class,
		] as $class){
			self::assertNotNull($registry->getUpgrader($class), $class);
		}
		self::assertTrue($registry->isIgnored(LevelSoundEventPacket113::class));
		foreach([
			PlayerListPacket::class, SetActorDataPacket::class, MovePlayerPacket::class, MoveActorAbsolutePacket::class, MoveActorDeltaPacket::class,
			SetActorMotionPacket::class, AddPlayerPacket::class, RemoveActorPacket::class, AnimatePacket::class, ActorEventPacket::class, TextPacket::class,
			InventoryContentPacket::class, InventorySlotPacket::class, MobEquipmentPacket::class, MobArmorEquipmentPacket::class, CreativeContentPacket::class,
			ContainerClosePacket::class, UpdateBlockPacket::class, UpdateBlockSyncedPacket::class, LevelEventPacket::class, LevelSoundEventPacket::class,
			BlockEventPacket::class, BlockActorDataPacket::class, AddItemActorPacket::class, TakeItemActorPacket::class, AvailableCommandsPacket::class,
		] as $class){
			self::assertNotNull($registry->getDowngrader($class), $class);
		}
		foreach([
			AvailableActorIdentifiersPacket::class, BiomeDefinitionListPacket::class, NetworkChunkPublisherUpdatePacket::class,
		] as $class){
			self::assertTrue($registry->isDropped($class), $class);
		}
	}
}
