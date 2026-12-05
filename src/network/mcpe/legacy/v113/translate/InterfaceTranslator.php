<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\translate;

use pocketmine\network\mcpe\legacy\v113\convert\TextSanitizer113;
use pocketmine\network\mcpe\legacy\v113\protocol\AvailableCommandsPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\BossEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\CommandStepPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\PlaySoundPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\SetCommandsEnabledPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\StopSoundPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\TransferPacket113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\BossEventPacket;
use pocketmine\network\mcpe\protocol\CommandRequestPacket;
use pocketmine\network\mcpe\protocol\PlaySoundPacket;
use pocketmine\network\mcpe\protocol\SetCommandsEnabledPacket;
use pocketmine\network\mcpe\protocol\StopSoundPacket;
use pocketmine\network\mcpe\protocol\TransferPacket;
use pocketmine\network\mcpe\protocol\types\BlockPosition;
use pocketmine\network\mcpe\protocol\types\command\CommandOriginData;
use function array_values;
use function count;
use function is_array;
use function is_string;
use function json_decode;
use function json_encode;
use function preg_match;
use function trim;
use const JSON_INVALID_UTF8_SUBSTITUTE;
use const JSON_THROW_ON_ERROR;

final class InterfaceTranslator implements Translator{
	public function register(TranslatorRegistry $registry) : void{
		$registry->downgrade(AvailableCommandsPacket::class, self::commands(...));
		$registry->upgrade(CommandStepPacket113::class, self::commandStep(...));
		$registry->downgrade(SetCommandsEnabledPacket::class, static fn(SetCommandsEnabledPacket $packet, Legacy113Session $session) : array => [
			SetCommandsEnabledPacket113::create($packet->enabled)
		]);
		$registry->downgrade(PlaySoundPacket::class, static fn(PlaySoundPacket $packet, Legacy113Session $session) : array => [
			PlaySoundPacket113::create($packet->soundName, new BlockPosition(
				(int) ($packet->x * 8), (int) ($packet->y * 8), (int) ($packet->z * 8)
			), $packet->volume, $packet->pitch)
		]);
		$registry->downgrade(StopSoundPacket::class, static fn(StopSoundPacket $packet, Legacy113Session $session) : array => [
			StopSoundPacket113::create($packet->soundName, $packet->stopAll)
		]);
		$registry->downgrade(TransferPacket::class, static fn(TransferPacket $packet, Legacy113Session $session) : array => [
			TransferPacket113::create($packet->address, $packet->port)
		]);
		$registry->downgrade(BossEventPacket::class, static function(BossEventPacket $packet, Legacy113Session $session) : array{
			if($packet->eventType < BossEventPacket113::TYPE_SHOW || $packet->eventType > BossEventPacket113::TYPE_TEXTURE){
				return [];
			}
			return [BossEventPacket113::create(
				$packet->bossActorUniqueId, $packet->eventType, TextSanitizer113::clean($packet->title),
				$packet->healthPercent, (int) $packet->darkenScreen, $packet->color->value, $packet->overlay->value,
				$packet->playerActorUniqueId
			)];
		});
	}

	/** @return list<AvailableCommandsPacket113> */
	private static function commands(AvailableCommandsPacket $packet, Legacy113Session $session) : array{
		$commands = [];
		// NetworkSession already filtered this packet by the player's permissions.
		foreach($packet->commandData as $command){
			$aliases = [];
			$aliasEnum = $packet->enums[$command->getAliasEnumIndex()] ?? null;
			foreach($aliasEnum?->getValueIndexes() ?? [] as $index){
				if(isset($packet->enumValues[$index]) && $packet->enumValues[$index] !== $command->getName()){
					$aliases[] = $packet->enumValues[$index];
				}
			}
			$commands[$command->getName()] = ["versions" => [[
				"aliases" => $aliases,
				"description" => TextSanitizer113::clean($command->getDescription()),
				"overloads" => ["default" => [
					"input" => ["parameters" => [["name" => "args", "type" => "rawtext", "optional" => true]]],
					"output" => (object) []
				]],
				"permission" => "any"
			]]];
		}
		return [AvailableCommandsPacket113::create(
			json_encode((object) $commands, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR), ""
		)];
	}

	/** @return list<CommandRequestPacket> */
	private static function commandStep(CommandStepPacket113 $packet, Legacy113Session $session) : array{
		$player = $session->getSession()->getPlayer();
		if($player === null || !$player->isAlive() || preg_match('/^[a-zA-Z0-9_:.\-]+$/D', $packet->command) !== 1){
			return [];
		}
		$input = $packet->inputJson === "" ? [] : json_decode($packet->inputJson, true, 8);
		if($input !== null && !is_array($input)){
			return [];
		}
		$args = array_values($input ?? []);
		$argument = $args[0] ?? "";
		if(count($args) > 1 || !is_string($argument) || preg_match('/[\x00-\x1f]/', $argument) !== 0){
			return [];
		}
		$origin = new CommandOriginData();
		$origin->type = CommandOriginData::ORIGIN_PLAYER;
		$origin->uuid = $player->getUniqueId();
		$origin->requestId = "";
		$origin->playerActorUniqueId = $player->getId();
		return [CommandRequestPacket::create(trim("/" . $packet->command . " " . $argument), $origin, false, "", 0)];
	}
}
