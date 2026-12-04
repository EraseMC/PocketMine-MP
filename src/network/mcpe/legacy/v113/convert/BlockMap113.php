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

namespace pocketmine\network\mcpe\legacy\v113\convert;

use pocketmine\data\bedrock\block\BlockStateData;
use pocketmine\data\bedrock\block\BlockStateSerializeException;
use pocketmine\network\mcpe\convert\BlockTranslator;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\utils\Filesystem;
use pocketmine\world\format\io\GlobalBlockStateHandlers;
use function dirname;
use function json_decode;
use const JSON_THROW_ON_ERROR;

final class BlockMap113{
	public const BASE_PROTOCOL = ProtocolInfo::PROTOCOL_1_16_0;

	/** @var list<int>|null */
	private static ?array $legacyByNetworkId = null;
	/** @var array<string, string>|null */
	private static ?array $fallbacksAfter407 = null;

	/** @var array<int, int> */
	private array $legacyByUnknownState = [];
	private BlockTranslator $translator;
	private int $fallbackNetworkId;

	public function __construct(){
		$this->translator = BlockTranslator::loadFromProtocolId(self::BASE_PROTOCOL);
		$this->fallbackNetworkId = $this->translator->getBlockStateDictionary()->lookupStateIdFromData($this->translator->getFallbackStateData()) ??
			throw new \LogicException("The 1.16.0 palette is missing its fallback state");
		if(self::$legacyByNetworkId === null){
			/** @var list<array{int, int}> $pairs */
			$pairs = json_decode(Filesystem::fileGetContents(dirname(__DIR__, 6) . "/resources/legacy113/block-map.json"), true, flags: JSON_THROW_ON_ERROR);
			$packed = [];
			foreach($pairs as [$id, $meta]){
				$packed[] = ($id << 4) | $meta;
			}
			self::$legacyByNetworkId = $packed;
		}
	}

	public function toLegacy(int $networkId) : int{
		return self::$legacyByNetworkId[$networkId] ?? throw new \OutOfBoundsException("Unknown 1.16.0 runtime block ID $networkId");
	}

	public function toLegacyBlockData(int $networkId) : int{
		$legacy = $this->toLegacy($networkId);
		return ($legacy >> 4) | (($legacy & 15) << 8);
	}

	public function toLegacyFromInternal(int $internalStateId) : int{
		$networkId = $this->translator->internalIdToNetworkId($internalStateId);
		if($networkId === $this->fallbackNetworkId){
			return $this->legacyByUnknownState[$internalStateId] ??= $this->toLegacy($this->substituteAfter407($internalStateId) ?? $networkId);
		}
		return $this->toLegacy($networkId);
	}

	private function substituteAfter407(int $internalStateId) : ?int{
		try{
			$state = GlobalBlockStateHandlers::getSerializer()->serialize($internalStateId);
		}catch(BlockStateSerializeException){
			return null;
		}
		if(self::$fallbacksAfter407 === null){
			/** @var array<string, string> $fallbacks */
			$fallbacks = json_decode(Filesystem::fileGetContents(dirname(__DIR__, 6) . "/resources/legacy113/block-fallbacks-after-407.json"), true, flags: JSON_THROW_ON_ERROR);
			self::$fallbacksAfter407 = $fallbacks;
		}
		$name = self::$fallbacksAfter407[$state->getName()] ?? null;
		return $name !== null ? $this->translator->getBlockStateDictionary()->lookupStateIdFromData(BlockStateData::current($name, $state->getStates())) : null;
	}
}
