<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\translate;

use pocketmine\network\mcpe\legacy\v113\protocol\AdventureSettingsPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerClosePacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetContentPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetSlotPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\InteractPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\LevelSoundEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\PlayStatusPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\SetDifficultyPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\SetPlayerGameTypePacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\SetSpawnPositionPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\SetTimePacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\StartGamePacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\Attribute113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use pocketmine\network\mcpe\legacy\v113\protocol\UpdateAttributesPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\UseItemPacket113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\protocol\AdventureSettingsPacket;
use pocketmine\network\mcpe\protocol\AvailableActorIdentifiersPacket;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\BiomeDefinitionListPacket;
use pocketmine\network\mcpe\protocol\CreativeContentPacket;
use pocketmine\network\mcpe\protocol\InventoryContentPacket;
use pocketmine\network\mcpe\protocol\InventorySlotPacket;
use pocketmine\network\mcpe\protocol\NetworkChunkPublisherUpdatePacket;
use pocketmine\network\mcpe\protocol\PlayStatusPacket;
use pocketmine\network\mcpe\protocol\SetDifficultyPacket;
use pocketmine\network\mcpe\protocol\SetPlayerGameTypePacket;
use pocketmine\network\mcpe\protocol\SetSpawnPositionPacket;
use pocketmine\network\mcpe\protocol\SetTimePacket;
use pocketmine\network\mcpe\protocol\StartGamePacket;
use pocketmine\network\mcpe\protocol\types\GameMode;
use pocketmine\network\mcpe\protocol\types\entity\UpdateAttribute;
use pocketmine\network\mcpe\protocol\UpdateAttributesPacket;
use function array_fill;
use function array_map;
use function max;
use function min;
use function range;

/**
 * Packets of the spawn sequence.
 */
final class SpawnTranslator implements Translator{
	private const INT32_MIN = -2147483648;
	private const INT32_MAX = 2147483647;

	/** Attributes a 1.1 client knows; others (lava movement, luck…) do not exist there. */
	private const ATTRIBUTES = [
		"minecraft:absorption" => true,
		"minecraft:player.saturation" => true,
		"minecraft:player.exhaustion" => true,
		"minecraft:knockback_resistance" => true,
		"minecraft:health" => true,
		"minecraft:movement" => true,
		"minecraft:follow_range" => true,
		"minecraft:player.hunger" => true,
		"minecraft:attack_damage" => true,
		"minecraft:player.level" => true,
		"minecraft:player.experience" => true,
	];

	private const ADVENTURE_FLAGS = AdventureSettingsPacket113::FLAG_WORLD_IMMUTABLE | AdventureSettingsPacket113::FLAG_NO_PVP |
		AdventureSettingsPacket113::FLAG_AUTO_JUMP | AdventureSettingsPacket113::FLAG_ALLOW_FLIGHT | AdventureSettingsPacket113::FLAG_NO_CLIP |
		AdventureSettingsPacket113::FLAG_WORLD_BUILDER | AdventureSettingsPacket113::FLAG_IS_FLYING | AdventureSettingsPacket113::FLAG_MUTED;

	public static function gamemode(GameMode $gamemode) : int{
		return match($gamemode){
			GameMode::SURVIVAL => 0,
			GameMode::CREATIVE, GameMode::CREATIVE_VIEWER => 1,
			GameMode::ADVENTURE => 2,
			//1.1 has no spectator mode: creative gives the same free flight, the server keeps the player from interacting
			GameMode::SURVIVAL_VIEWER, GameMode::SPECTATOR => 1,
			GameMode::DEFAULT => 0
		};
	}

	private static function int32(int $value) : int{
		return max(self::INT32_MIN, min(self::INT32_MAX, $value));
	}

	public function register(TranslatorRegistry $registry) : void{
		$registry->ignore(InteractPacket113::class, "stage 4: entity interaction. Mouseover has no gameplay action");
		$registry->ignore(UseItemPacket113::class, "stage 4/5: item interaction");
		$registry->ignore(LevelSoundEventPacket113::class, "stage 4: gameplay sounds");
		$registry->ignore(ContainerSetSlotPacket113::class, "stage 5: classic inventory");
		$registry->ignore(ContainerClosePacket113::class, "stage 5: classic inventory");

		$registry->drop(AvailableActorIdentifiersPacket::class, "1.1 uses built-in numeric actor IDs");
		$registry->drop(BiomeDefinitionListPacket::class, "1.1 uses built-in biome IDs");
		$registry->drop(NetworkChunkPublisherUpdatePacket::class, "1.1 receives chunks without a publisher update");
		$registry->drop(CreativeContentPacket::class, "stage 5: classic creative inventory");
		$registry->drop(AvailableCommandsPacket::class, "stage 6: legacy command descriptions");
		$registry->drop(InventoryContentPacket::class, "stage 5: classic inventory");
		$registry->drop(InventorySlotPacket::class, "stage 5: classic inventory");

		$registry->downgrade(StartGamePacket::class, static function(StartGamePacket $packet, Legacy113Session $session) : array{
			$settings = $packet->levelSettings;
			return [StartGamePacket113::create(
				$packet->actorUniqueId,
				$packet->actorRuntimeId,
				self::gamemode($packet->playerGamemode),
				$packet->playerPosition,
				$packet->pitch,
				$packet->yaw,
				self::int32($settings->seed),
				$settings->spawnSettings->getDimension(),
				$settings->generator,
				self::gamemode($settings->worldGamemode),
				$settings->difficulty,
				$settings->spawnPosition,
				true,
				$settings->time,
				false,
				$settings->rainLevel,
				$settings->lightningLevel,
				$settings->commandsEnabled,
				false,
				[],
				"",
				$packet->worldName,
				"",
				false,
				$packet->currentTick
			)];
		});
		$registry->downgrade(SetTimePacket::class, static fn(SetTimePacket $packet, Legacy113Session $session) : array => [
			SetTimePacket113::create(self::int32($packet->time))
		]);
		$registry->downgrade(SetSpawnPositionPacket::class, static fn(SetSpawnPositionPacket $packet, Legacy113Session $session) : array => [
			SetSpawnPositionPacket113::create($packet->spawnType, $packet->spawnPosition, false)
		]);
		$registry->downgrade(SetPlayerGameTypePacket::class, static fn(SetPlayerGameTypePacket $packet, Legacy113Session $session) : array => [
			SetPlayerGameTypePacket113::create(self::gamemode($packet->gamemode))
		]);
		$registry->downgrade(SetDifficultyPacket::class, static fn(SetDifficultyPacket $packet, Legacy113Session $session) : array => [
			SetDifficultyPacket113::create($packet->difficulty)
		]);
		$registry->downgrade(UpdateAttributesPacket::class, static function(UpdateAttributesPacket $packet, Legacy113Session $session) : array{
			$attributes = [];
			foreach($packet->entries as $entry){
				if(isset(self::ATTRIBUTES[$entry->getId()])){
					$attributes[] = new Attribute113($entry->getMin(), $entry->getMax(), $entry->getCurrent(), $entry->getDefault(), $entry->getId());
				}
			}
			return $attributes === [] ? [] : [UpdateAttributesPacket113::create($packet->actorRuntimeId, $attributes)];
		});
		$registry->downgrade(AdventureSettingsPacket::class, static fn(AdventureSettingsPacket $packet, Legacy113Session $session) : array => [
			AdventureSettingsPacket113::create(
				$packet->flags & self::ADVENTURE_FLAGS,
				($packet->flags2 & AdventureSettingsPacket::OPERATOR) !== 0 ? AdventureSettingsPacket113::PERMISSION_OPERATOR : AdventureSettingsPacket113::PERMISSION_NORMAL
			)
		]);

		//TODO stage 5: replaced by the inventory translator, which sends the real contents
		$registry->downgrade(PlayStatusPacket::class, static function(PlayStatusPacket $packet, Legacy113Session $session) : array{
			if($packet->status !== PlayStatusPacket::PLAYER_SPAWN){
				return [PlayStatusPacket113::create($packet->status)];
			}
			$player = $session->getSession()->getPlayer();
			$uniqueId = $player !== null ? $player->getId() : 0;
			$air = new ItemStack113(0);
			return [
				ContainerSetContentPacket113::create(ContainerSetContentPacket113::WINDOW_INVENTORY, $uniqueId, array_fill(0, 45, $air), array_map(static fn(int $slot) : int => $slot + 9, range(0, 8))),
				ContainerSetContentPacket113::create(ContainerSetContentPacket113::WINDOW_ARMOR, $uniqueId, array_fill(0, 4, $air), []),
				PlayStatusPacket113::create($packet->status)
			];
		});
	}
}
