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

namespace pocketmine\network\mcpe\convert;

use pocketmine\block\VanillaBlocks;
use pocketmine\data\bedrock\BedrockDataFiles;
use pocketmine\data\bedrock\block\BlockStateData;
use pocketmine\data\bedrock\block\BlockStateSerializeException;
use pocketmine\data\bedrock\block\BlockStateSerializer;
use pocketmine\data\bedrock\block\BlockTypeNames;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\utils\AssumptionFailedError;
use pocketmine\utils\Filesystem;
use pocketmine\world\format\io\GlobalBlockStateHandlers;
use function str_replace;

/**
 * @internal
 */
final class BlockTranslator{
	/** @var array<string, BlockStateDictionary> */
	private static array $dictionaryCache = [];
	/** @var array<string, string> */
	private static array $legacyPaletteCache = [];
	public const CANONICAL_BLOCK_STATES_PATH = 0;
	public const BLOCK_STATE_META_MAP_PATH = 1;

	private const PATHS = [
		ProtocolInfo::CURRENT_PROTOCOL => [
			self::CANONICAL_BLOCK_STATES_PATH => '',
			self::BLOCK_STATE_META_MAP_PATH => '',
		],
		ProtocolInfo::PROTOCOL_1_26_60 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.26.60',
			self::BLOCK_STATE_META_MAP_PATH => '-1.26.60',
		],
		ProtocolInfo::PROTOCOL_1_26_50 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.26.50',
			self::BLOCK_STATE_META_MAP_PATH => '-1.26.50',
		],
		ProtocolInfo::PROTOCOL_1_26_45 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.26.40',
			self::BLOCK_STATE_META_MAP_PATH => '-1.26.40',
		],
		ProtocolInfo::PROTOCOL_1_26_44 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.26.40',
			self::BLOCK_STATE_META_MAP_PATH => '-1.26.40',
		],
		ProtocolInfo::PROTOCOL_1_26_40 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.26.40',
			self::BLOCK_STATE_META_MAP_PATH => '-1.26.40',
		],
		ProtocolInfo::PROTOCOL_1_26_30 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.26.30',
			self::BLOCK_STATE_META_MAP_PATH => '-1.26.30',
		],
		ProtocolInfo::PROTOCOL_1_26_20 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.26.20',
			self::BLOCK_STATE_META_MAP_PATH => '-1.26.20',
		],
		ProtocolInfo::PROTOCOL_1_26_10 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.26.10',
			self::BLOCK_STATE_META_MAP_PATH => '-1.26.10',
		],
		ProtocolInfo::PROTOCOL_1_26_0 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.26.0',
			self::BLOCK_STATE_META_MAP_PATH => '-1.26.0',
		],
		ProtocolInfo::PROTOCOL_1_21_130 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.26.0',
			self::BLOCK_STATE_META_MAP_PATH => '-1.26.0',
		],
		ProtocolInfo::PROTOCOL_1_21_124 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.26.0',
			self::BLOCK_STATE_META_MAP_PATH => '-1.26.0',
		],
		ProtocolInfo::PROTOCOL_1_21_120 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.26.0',
			self::BLOCK_STATE_META_MAP_PATH => '-1.26.0',
		],
		ProtocolInfo::PROTOCOL_1_21_111 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.26.0',
			self::BLOCK_STATE_META_MAP_PATH => '-1.26.0',
		],
		ProtocolInfo::PROTOCOL_1_21_100 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.21.100',
			self::BLOCK_STATE_META_MAP_PATH => '-1.21.100',
		],
		ProtocolInfo::PROTOCOL_1_21_93 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.21.93',
			self::BLOCK_STATE_META_MAP_PATH => '-1.21.93',
		],
		ProtocolInfo::PROTOCOL_1_21_90 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.21.93',
			self::BLOCK_STATE_META_MAP_PATH => '-1.21.93',
		],
		ProtocolInfo::PROTOCOL_1_21_80 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.21.93',
			self::BLOCK_STATE_META_MAP_PATH => '-1.21.93',
		],
		ProtocolInfo::PROTOCOL_1_21_70 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.21.70',
			self::BLOCK_STATE_META_MAP_PATH => '-1.21.70',
		],
		ProtocolInfo::PROTOCOL_1_21_60 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.21.60',
			self::BLOCK_STATE_META_MAP_PATH => '-1.21.60',
		],
		ProtocolInfo::PROTOCOL_1_21_50 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.21.50',
			self::BLOCK_STATE_META_MAP_PATH => '-1.21.50',
		],
		ProtocolInfo::PROTOCOL_1_21_40 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.21.40',
			self::BLOCK_STATE_META_MAP_PATH => '-1.21.40',
		],
		ProtocolInfo::PROTOCOL_1_21_30 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.21.30',
			self::BLOCK_STATE_META_MAP_PATH => '-1.21.30',
		],
		ProtocolInfo::PROTOCOL_1_21_20 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.21.20',
			self::BLOCK_STATE_META_MAP_PATH => '-1.21.20',
		],
		ProtocolInfo::PROTOCOL_1_21_2 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.21.2',
			self::BLOCK_STATE_META_MAP_PATH => '-1.21.2',
		],
		ProtocolInfo::PROTOCOL_1_21_0 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.21.2',
			self::BLOCK_STATE_META_MAP_PATH => '-1.21.2',
		],
		ProtocolInfo::PROTOCOL_1_20_80 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.20.80',
			self::BLOCK_STATE_META_MAP_PATH => '-1.20.80',
		],
		ProtocolInfo::PROTOCOL_1_20_70 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.20.70',
			self::BLOCK_STATE_META_MAP_PATH => '-1.20.70',
		],
		ProtocolInfo::PROTOCOL_1_20_60 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.20.60',
			self::BLOCK_STATE_META_MAP_PATH => '-1.20.60',
		],
		ProtocolInfo::PROTOCOL_1_20_50 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.20.50',
			self::BLOCK_STATE_META_MAP_PATH => '-1.20.50',
		],
		ProtocolInfo::PROTOCOL_1_20_40 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.20.40',
			self::BLOCK_STATE_META_MAP_PATH => '-1.20.40',
		],
		ProtocolInfo::PROTOCOL_1_20_30 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.20.30',
			self::BLOCK_STATE_META_MAP_PATH => '-1.20.30',
		],
		ProtocolInfo::PROTOCOL_1_20_10 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.20.10',
			self::BLOCK_STATE_META_MAP_PATH => '-1.20.10',
		],
		ProtocolInfo::PROTOCOL_1_20_0 => [
			self::CANONICAL_BLOCK_STATES_PATH => '-1.20.0',
			self::BLOCK_STATE_META_MAP_PATH => '-1.20.0',
		],
		ProtocolInfo::PROTOCOL_1_19_80 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.19.80', self::BLOCK_STATE_META_MAP_PATH => '-1.19.80'],
		ProtocolInfo::PROTOCOL_1_19_70 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.19.70', self::BLOCK_STATE_META_MAP_PATH => '-1.19.70'],
		ProtocolInfo::PROTOCOL_1_19_63 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.19.63', self::BLOCK_STATE_META_MAP_PATH => '-1.19.63'],
		ProtocolInfo::PROTOCOL_1_19_60 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.19.63', self::BLOCK_STATE_META_MAP_PATH => '-1.19.63'],
		ProtocolInfo::PROTOCOL_1_19_50 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.19.50', self::BLOCK_STATE_META_MAP_PATH => '-1.19.50'],
		ProtocolInfo::PROTOCOL_1_19_40 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.19.40', self::BLOCK_STATE_META_MAP_PATH => '-1.19.40'],
		ProtocolInfo::PROTOCOL_1_19_30 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.19.40', self::BLOCK_STATE_META_MAP_PATH => '-1.19.40'],
		ProtocolInfo::PROTOCOL_1_19_21 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.19.40', self::BLOCK_STATE_META_MAP_PATH => '-1.19.40'],
		ProtocolInfo::PROTOCOL_1_19_20 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.19.40', self::BLOCK_STATE_META_MAP_PATH => '-1.19.40'],
		ProtocolInfo::PROTOCOL_1_19_10 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.19.10', self::BLOCK_STATE_META_MAP_PATH => '-1.19.10'],
		ProtocolInfo::PROTOCOL_1_19_0 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.19.10', self::BLOCK_STATE_META_MAP_PATH => '-1.19.10'],
		ProtocolInfo::PROTOCOL_1_18_30 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.18.30', self::BLOCK_STATE_META_MAP_PATH => '-1.18.30'],
		ProtocolInfo::PROTOCOL_1_18_10 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.18.10', self::BLOCK_STATE_META_MAP_PATH => '-1.18.10'],
		ProtocolInfo::PROTOCOL_1_18_0 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.18.0', self::BLOCK_STATE_META_MAP_PATH => '-1.18.0'],
		ProtocolInfo::PROTOCOL_1_17_40 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.17.40', self::BLOCK_STATE_META_MAP_PATH => '-1.17.40'],
		ProtocolInfo::PROTOCOL_1_17_30 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.17.30', self::BLOCK_STATE_META_MAP_PATH => '-1.17.30'],
		ProtocolInfo::PROTOCOL_1_17_10 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.17.10', self::BLOCK_STATE_META_MAP_PATH => '-1.17.10'],
		ProtocolInfo::PROTOCOL_1_17_0 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.17.0', self::BLOCK_STATE_META_MAP_PATH => '-1.17.0'],
		ProtocolInfo::PROTOCOL_1_16_220 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.16.210', self::BLOCK_STATE_META_MAP_PATH => '-1.16.210'],
		ProtocolInfo::PROTOCOL_1_16_210 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.16.210', self::BLOCK_STATE_META_MAP_PATH => '-1.16.210'],
		ProtocolInfo::PROTOCOL_1_16_200 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.16.100', self::BLOCK_STATE_META_MAP_PATH => '-1.16.100'],
		ProtocolInfo::PROTOCOL_1_16_100 => [self::CANONICAL_BLOCK_STATES_PATH => '-1.16.100', self::BLOCK_STATE_META_MAP_PATH => '-1.16.100'],
	];

	/**
	 * Before 1.16.100 the server sends the whole block palette in StartGamePacket; these files are that list and define
	 * the runtime IDs by their order.
	 */
	private const LEGACY_NETWORK_PALETTES = [
		ProtocolInfo::PROTOCOL_1_16_20 => [BedrockDataFiles::REQUIRED_BLOCK_STATES_1_16_20_NBT, '-1.16.20'],
		ProtocolInfo::PROTOCOL_1_16_0 => [BedrockDataFiles::REQUIRED_BLOCK_STATES_1_16_0_NBT, '-1.16.0'],
	];

	/**
	 * @var int[]
	 * @phpstan-var array<int, int>
	 */
	private array $networkIdCache = [];

	/** Used when a blockstate can't be correctly serialized (e.g. because it's unknown) */
	private BlockStateData $fallbackStateData;
	private int $fallbackStateId;

	public static function loadFromProtocolId(int $protocolId, bool $networkIdsAreHashes = false) : BlockTranslator{
		if(isset(self::LEGACY_NETWORK_PALETTES[$protocolId])){
			[$palettePath, $metaMapSuffix] = self::LEGACY_NETWORK_PALETTES[$protocolId];
			$cacheKey = "legacy:" . $palettePath . ":" . $metaMapSuffix;
			if(!isset(self::$dictionaryCache[$cacheKey])){
				$networkPalette = Filesystem::fileGetContents($palettePath);
				$metaMappingRaw = Filesystem::fileGetContents(str_replace(".json", $metaMapSuffix . ".json", BedrockDataFiles::BLOCK_STATE_META_MAP_JSON));
				self::$dictionaryCache[$cacheKey] = BlockStateDictionary::loadFromPalette(BlockStateDictionary::loadLegacyPaletteFromString($networkPalette), $metaMappingRaw);
				self::$legacyPaletteCache[$cacheKey] = $networkPalette;
			}
			return new self(
				self::$dictionaryCache[$cacheKey],
				GlobalBlockStateHandlers::getSerializer(),
				self::$legacyPaletteCache[$cacheKey]
			);
		}
		$paths = self::PATHS[$protocolId];
		$cacheKey = $paths[self::CANONICAL_BLOCK_STATES_PATH] . ":" . $paths[self::BLOCK_STATE_META_MAP_PATH] . ":" . ($networkIdsAreHashes ? "hash" : "id");
		if(!isset(self::$dictionaryCache[$cacheKey])){
			$canonicalBlockStatesRaw = Filesystem::fileGetContents(str_replace(".nbt", $paths[self::CANONICAL_BLOCK_STATES_PATH] . ".nbt", BedrockDataFiles::CANONICAL_BLOCK_STATES_NBT));
			$metaMappingRaw = Filesystem::fileGetContents(str_replace(".json", $paths[self::BLOCK_STATE_META_MAP_PATH] . ".json", BedrockDataFiles::BLOCK_STATE_META_MAP_JSON));
			self::$dictionaryCache[$cacheKey] = BlockStateDictionary::loadFromString($canonicalBlockStatesRaw, $metaMappingRaw, $networkIdsAreHashes);
		}
		return new self(
			self::$dictionaryCache[$cacheKey],
			GlobalBlockStateHandlers::getSerializer(),
		);
	}

	public function __construct(
		private BlockStateDictionary $blockStateDictionary,
		private BlockStateSerializer $blockStateSerializer,
		private ?string $legacyNetworkPalette = null
	){
		$this->fallbackStateData = BlockStateData::current(BlockTypeNames::INFO_UPDATE, []);
		$this->fallbackStateId = $this->blockStateDictionary->lookupStateIdFromData($this->fallbackStateData) ??
			throw new AssumptionFailedError(BlockTypeNames::INFO_UPDATE . " should always exist");
	}

	public function internalIdToNetworkId(int $internalStateId) : int{
		if(isset($this->networkIdCache[$internalStateId])){
			return $this->networkIdCache[$internalStateId];
		}

		try{
			$blockStateData = $this->blockStateSerializer->serialize($internalStateId);

			$networkId = $this->blockStateDictionary->lookupStateIdFromData($blockStateData);
			if($networkId === null){
				throw new BlockStateSerializeException("Unmapped blockstate returned by blockstate serializer: " . $blockStateData->toNbt());
			}
		}catch(BlockStateSerializeException){
			//TODO: this will swallow any error caused by invalid block properties; this is not ideal, but it should be
			//covered by unit tests, so this is probably a safe assumption.
			$networkId = $this->substituteNetworkId($internalStateId) ?? $this->fallbackStateId;
		}

		return $this->networkIdCache[$internalStateId] = $networkId;
	}

	/**
	 * Old palettes lack blocks such as cherry and azalea. Legacy clients disconnect on chunks full of info_update
	 * stand-ins, so blocks with a close relative in the old palette are shown as that relative instead.
	 */
	private function substituteNetworkId(int $internalStateId) : ?int{
		try{
			$name = $this->blockStateSerializer->serialize($internalStateId)->getName();
		}catch(BlockStateSerializeException){
			return null;
		}

		$substitute = match($name){
			BlockTypeNames::CHERRY_LEAVES, BlockTypeNames::AZALEA_LEAVES, BlockTypeNames::AZALEA_LEAVES_FLOWERED,
			BlockTypeNames::AZALEA, BlockTypeNames::FLOWERING_AZALEA => VanillaBlocks::OAK_LEAVES()->setNoDecay(true),
			BlockTypeNames::CHERRY_LOG, BlockTypeNames::CHERRY_WOOD, BlockTypeNames::STRIPPED_CHERRY_LOG,
			BlockTypeNames::STRIPPED_CHERRY_WOOD => VanillaBlocks::OAK_LOG(),
			BlockTypeNames::CHERRY_PLANKS => VanillaBlocks::OAK_PLANKS(),
			BlockTypeNames::PINK_PETALS => VanillaBlocks::AIR(),
			default => null,
		};

		if($substitute === null){
			return null;
		}

		try{
			return $this->blockStateDictionary->lookupStateIdFromData($this->blockStateSerializer->serialize($substitute->getStateId()));
		}catch(BlockStateSerializeException){
			return null;
		}
	}

	/**
	 * Looks up the network state data associated with the given internal state ID.
	 */
	public function internalIdToNetworkStateData(int $internalStateId) : BlockStateData{
		//we don't directly use the blockstate serializer here - we can't assume that the network blockstate NBT is the
		//same as the disk blockstate NBT, in case we decide to have different world version than network version (or in
		//case someone wants to implement multi version).
		$networkRuntimeId = $this->internalIdToNetworkId($internalStateId);

		return $this->blockStateDictionary->generateDataFromStateId($networkRuntimeId) ?? throw new AssumptionFailedError("We just looked up this state ID, so it must exist");
	}

	/**
	 * Looks up the current network state data associated with the given internal state ID.
	 *
	 * For palettes that predate some block properties (e.g. fire, chorus plant and redstone wire connections before
	 * 1.26.60) the properties the client can't represent have their default values.
	 */
	public function internalIdToCurrentNetworkStateData(int $internalStateId) : BlockStateData{
		//we don't directly use the blockstate serializer here - we can't assume that the network blockstate NBT is the
		//same as the disk blockstate NBT, in case we decide to have different world version than network version (or in
		//case someone wants to implement multi version).
		$networkRuntimeId = $this->internalIdToNetworkId($internalStateId);

		return $this->blockStateDictionary->generateCurrentDataFromStateId($networkRuntimeId) ?? throw new AssumptionFailedError("We just looked up this state ID, so it must exist");
	}

	public function getBlockStateDictionary() : BlockStateDictionary{ return $this->blockStateDictionary; }

	public function useBlockNetworkIdsHashes() : bool{ return $this->blockStateDictionary->useBlockNetworkIdsHashes(); }

	public function getFallbackStateData() : BlockStateData{ return $this->fallbackStateData; }

	/**
	 * Returns the encoded block palette which must be sent in StartGamePacket, for protocols before 1.16.100.
	 */
	public function getLegacyNetworkPalette() : ?string{ return $this->legacyNetworkPalette; }
}
