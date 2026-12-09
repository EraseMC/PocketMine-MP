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

use pocketmine\data\bedrock\block\BlockStateData;
use pocketmine\data\bedrock\block\BlockTypeNames;
use pocketmine\nbt\LittleEndianNbtSerializer;
use pocketmine\nbt\NbtDataException;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\Tag;
use pocketmine\nbt\TreeRoot;
use pocketmine\network\mcpe\protocol\serializer\NetworkNbtSerializer;
use pocketmine\utils\Utils;
use pocketmine\world\format\io\GlobalBlockStateHandlers;
use function array_diff_key;
use function array_filter;
use function array_key_first;
use function array_map;
use function array_merge;
use function count;
use function get_debug_type;
use function is_array;
use function is_int;
use function is_string;
use function json_decode;
use const JSON_THROW_ON_ERROR;

/**
 * Handles translation of network block runtime IDs into blockstate data, and vice versa
 */
final class BlockStateDictionary{
	/**
	 * @var int[][]|int[]
	 * @phpstan-var array<string, array<string, int>|int>
	 */
	private array $stateDataToStateIdLookup = [];

	/**
	 * @var int[][]|null
	 * @phpstan-var array<string, array<int, int>|int>|null
	 */
	private ?array $idMetaToStateIdLookupCache = null;

	/**
	 * @var int[][]|null
	 * @phpstan-var array<string, array<int, int>>|null
	 */
	private ?array $originalIdMetaToStateIdLookupCache = null;

	/**
	 * @var Tag[][]
	 * @phpstan-var array<string, array<string, Tag>>
	 */
	private array $fixedPropertiesCache = [];

	/*
	 * States are kept as flat scalar lists rather than one object per state: every protocol keeps its dictionary
	 * alive for the whole run, and the cyclic GC walks every object reachable from a possible root. Tens of
	 * thousands of entry objects per palette made each collection cost well over 100ms on a multi-version server.
	 */

	/** @phpstan-var array<int, string> */
	private array $stateNames = [];
	/** @phpstan-var array<int, string> */
	private array $rawStateProperties = [];
	/** @phpstan-var array<int, int> */
	private array $metas = [];
	/**
	 * Legacy palettes only: the state as the old client names it, encoded as NBT.
	 * @phpstan-var array<int, string>
	 */
	private array $oldStateNbt = [];
	/** @phpstan-var array<int, BlockStateData> */
	private array $oldStateCache = [];

	/**
	 * @param BlockStateDictionaryEntry[] $states
	 * @param Tag[][]                     $addedPropertyDefaults properties the upgrader added to all states of a block
	 *
	 * @phpstan-param list<BlockStateDictionaryEntry> $states
	 * @phpstan-param array<string, array<string, Tag>> $addedPropertyDefaults
	 */
	public function __construct(
		array $states,
		private array $addedPropertyDefaults = [],
		private bool $networkIdsAreHashes = false
	){
		$table = [];
		$nbtSerializer = new LittleEndianNbtSerializer();
		foreach($states as $stateId => $stateNbt){
			$stateId = $this->networkIdsAreHashes ? $stateNbt->getNetworkIdHash() : $stateId;
			if(isset($this->stateNames[$stateId])){
				throw new \InvalidArgumentException(
					"Blockstate network ID collision between {$this->stateNames[$stateId]} and {$stateNbt->getStateName()} ($stateId)"
				);
			}
			$this->stateNames[$stateId] = $stateNbt->getStateName();
			$this->rawStateProperties[$stateId] = $stateNbt->getRawStateProperties();
			$this->metas[$stateId] = $stateNbt->getMeta();
			$oldState = $stateNbt->getOldBlockStateData();
			if($oldState !== null){
				$this->oldStateNbt[$stateId] = $nbtSerializer->write(new TreeRoot($oldState->toNbt()));
			}
			$table[$stateNbt->getStateName()][$stateNbt->getRawStateProperties()] = $stateId;
		}

		//setup fast path for stateless blocks
		foreach(Utils::stringifyKeys($table) as $name => $stateIds){
			if(count($stateIds) === 1){
				$this->stateDataToStateIdLookup[$name] = $stateIds[array_key_first($stateIds)];
			}else{
				$this->stateDataToStateIdLookup[$name] = $stateIds;
			}
		}

		$standardSkull = $this->stateDataToStateIdLookup[BlockTypeNames::SKELETON_SKULL] ?? null;
		if($standardSkull !== null){
			foreach([
				BlockTypeNames::WITHER_SKELETON_SKULL,
				BlockTypeNames::ZOMBIE_HEAD,
				BlockTypeNames::PLAYER_HEAD,
				BlockTypeNames::CREEPER_HEAD,
				BlockTypeNames::DRAGON_HEAD,
				BlockTypeNames::PIGLIN_HEAD
			] as $skull){
				if(!isset($this->stateDataToStateIdLookup[$skull])){
					$this->stateDataToStateIdLookup[$skull] = $standardSkull;
				}
			}
		}
	}

	/**
	 * @return int[][]
	 * @phpstan-return array<string, array<int, int>|int>
	 */
	private function getIdMetaToStateIdLookup() : array{
		if($this->idMetaToStateIdLookupCache === null){
			$table = [];
			//TODO: if we ever allow mutating the dictionary, this would need to be rebuilt on modification

			foreach($this->stateNames as $i => $stateName){
				$table[$stateName][$this->metas[$i]] = $i;
			}

			$this->idMetaToStateIdLookupCache = [];
			foreach(Utils::stringifyKeys($table) as $name => $metaToStateId){
				//if only one meta value exists
				if(count($metaToStateId) === 1){
					$this->idMetaToStateIdLookupCache[$name] = $metaToStateId[array_key_first($metaToStateId)];
				}else{
					$this->idMetaToStateIdLookupCache[$name] = $metaToStateId;
				}
			}
		}

		return $this->idMetaToStateIdLookupCache;
	}

	public function generateDataFromStateId(int $networkRuntimeId) : ?BlockStateData{
		if(isset($this->oldStateNbt[$networkRuntimeId])){
			return $this->oldStateCache[$networkRuntimeId] ??= BlockStateData::fromNbt(
				(new LittleEndianNbtSerializer())->read($this->oldStateNbt[$networkRuntimeId])->mustGetCompoundTag()
			);
		}
		return $this->generateCurrentDataFromStateId($networkRuntimeId);
	}

	public function generateCurrentDataFromStateId(int $networkRuntimeId) : ?BlockStateData{
		if(!isset($this->stateNames[$networkRuntimeId])){
			return null;
		}
		return new BlockStateData(
			$this->stateNames[$networkRuntimeId],
			BlockStateDictionaryEntry::decodeStateProperties($this->rawStateProperties[$networkRuntimeId]),
			BlockStateData::CURRENT_VERSION
		);
	}

	/**
	 * Searches for the appropriate state ID which matches the given blockstate NBT.
	 * Returns null if there were no matches.
	 */
	public function lookupStateIdFromData(BlockStateData $data) : ?int{
		$name = $data->getName();

		$lookup = $this->stateDataToStateIdLookup[$name] ?? null;
		if($lookup === null || is_int($lookup)){
			return $lookup;
		}
		$result = $lookup[BlockStateDictionaryEntry::encodeStateProperties($data->getStates())] ?? null;
		if($result === null && isset($this->addedPropertyDefaults[$name])){
			//this palette predates some properties of the block (e.g. stair corners), so look for the state with their defaults
			$result = $lookup[BlockStateDictionaryEntry::encodeStateProperties(array_merge($data->getStates(), $this->addedPropertyDefaults[$name]))] ?? null;
		}
		return $result ?? $this->lookupStateIdWithFixedProperties($name, $data->getStates(), $lookup);
	}

	/**
	 * @param Tag[] $states
	 * @param int[] $lookup
	 * @phpstan-param array<string, Tag> $states
	 * @phpstan-param array<string, int> $lookup
	 */
	private function lookupStateIdWithFixedProperties(string $name, array $states, array $lookup) : ?int{
		$fixedProperties = $this->fixedPropertiesCache[$name] ??= $this->findFixedProperties($lookup);
		$changed = false;
		foreach(Utils::stringifyKeys($fixedProperties) as $propertyName => $value){
			if(isset($states[$propertyName]) && !$states[$propertyName]->equals($value)){
				$states[$propertyName] = $value;
				$changed = true;
			}
		}
		return $changed ? $lookup[BlockStateDictionaryEntry::encodeStateProperties($states)] ?? null : null;
	}

	/**
	 * @param int[] $lookup
	 * @phpstan-param array<string, int> $lookup
	 *
	 * @return Tag[]
	 * @phpstan-return array<string, Tag>
	 */
	private function findFixedProperties(array $lookup) : array{
		$fixedProperties = null;
		foreach(Utils::stringifyKeys($lookup) as $rawStateProperties => $_){
			$properties = BlockStateDictionaryEntry::decodeStateProperties($rawStateProperties);
			if($fixedProperties === null){
				$fixedProperties = $properties;
				continue;
			}
			foreach(Utils::stringifyKeys($fixedProperties) as $propertyName => $value){
				if(!isset($properties[$propertyName]) || !$properties[$propertyName]->equals($value)){
					unset($fixedProperties[$propertyName]);
				}
			}
		}
		return $fixedProperties ?? [];
	}

	/**
	 * Returns the blockstate meta value associated with the given blockstate runtime ID.
	 * This is used for serializing crafting recipe inputs.
	 */
	public function getMetaFromStateId(int $networkRuntimeId) : ?int{
		return $this->metas[$networkRuntimeId] ?? null;
	}

	/**
	 * Returns the blockstate data associated with the given block ID and meta value.
	 * This is used for deserializing crafting recipe inputs.
	 */
	public function lookupStateIdFromIdMeta(string $id, int $meta) : ?int{
		$metas = $this->getIdMetaToStateIdLookup()[$id] ?? null;
		return match(true){
			$metas === null => null,
			is_int($metas) => $metas,
			is_array($metas) => $metas[$meta] ?? null
		};
	}

	/**
	 * Returns the state ID for the given block ID and meta value, where the block ID is the name used by the palette's
	 * own version rather than the current one (e.g. "minecraft:wool" rather than "minecraft:red_wool"). Legacy clients
	 * identify block items this way.
	 */
	public function lookupStateIdFromOriginalIdMeta(string $id, int $meta) : ?int{
		if($this->originalIdMetaToStateIdLookupCache === null){
			$table = [];
			foreach($this->stateNames as $i => $stateName){
				$name = isset($this->oldStateNbt[$i]) ? $this->generateDataFromStateId($i)?->getName() ?? $stateName : $stateName;
				$table[$name][$this->metas[$i]] ??= $i;
			}
			$this->oldStateCache = [];
			$this->originalIdMetaToStateIdLookupCache = $table;
		}
		return $this->originalIdMetaToStateIdLookupCache[$id][$meta] ?? null;
	}

	/**
	 * Returns an array mapping runtime ID => blockstate data.
	 * @return BlockStateDictionaryEntry[]
	 * @phpstan-return array<int, BlockStateDictionaryEntry>
	 */
	public function getStates() : array{
		$states = [];
		foreach($this->stateNames as $i => $stateName){
			$old = isset($this->oldStateNbt[$i]) ? $this->generateDataFromStateId($i) : null;
			$states[$i] = new BlockStateDictionaryEntry($stateName, BlockStateDictionaryEntry::decodeStateProperties($this->rawStateProperties[$i]), $this->metas[$i], $old);
		}
		return $states;
	}

	public function useBlockNetworkIdsHashes() : bool{ return $this->networkIdsAreHashes; }

	/**
	 * @return BlockStateData[]
	 * @phpstan-return list<BlockStateData>
	 *
	 * @throws NbtDataException
	 */
	public static function loadPaletteFromString(string $blockPaletteContents) : array{
		return array_map(
			fn(TreeRoot $root) => BlockStateData::fromNbt($root->mustGetCompoundTag()),
			(new NetworkNbtSerializer())->readMultiple($blockPaletteContents)
		);
	}

	/**
	 * Loads a pre-1.16.100 palette: a network-NBT list of {block, id} compounds, sent to the client as-is. The list
	 * order defines the runtime IDs.
	 *
	 * @return BlockStateData[]
	 * @phpstan-return list<BlockStateData>
	 */
	public static function loadLegacyPaletteFromString(string $blockPaletteContents) : array{
		$root = (new NetworkNbtSerializer())->read($blockPaletteContents)->getTag();
		if(!$root instanceof ListTag){
			throw new \InvalidArgumentException("Legacy block palette root should be a list, got " . get_debug_type($root));
		}
		$states = [];
		foreach($root->getValue() as $entry){
			$block = $entry instanceof CompoundTag ? $entry->getCompoundTag("block") : null;
			if($block === null){
				throw new \InvalidArgumentException("Legacy block palette entries should be compounds with a block state");
			}
			$states[] = BlockStateData::fromNbt($block);
		}
		return $states;
	}

	/**
	 * @param BlockStateData[] $palette
	 * @phpstan-param list<BlockStateData> $palette
	 */
	public static function loadFromPalette(array $palette, string $metaMapContents, bool $networkIdsAreHashes = false) : self{
		$upgrader = GlobalBlockStateHandlers::getUpgrader()->getBlockStateUpgrader();
		$metaMap = json_decode($metaMapContents, flags: JSON_THROW_ON_ERROR);
		if(!is_array($metaMap)){
			throw new \InvalidArgumentException("Invalid metaMap, expected array for root type, got " . get_debug_type($metaMap));
		}

		$entries = [];
		$addedPropertyDefaults = [];

		$uniqueNames = [];

		//this hack allows the internal cache index to use interned strings which are already available in the
		//core code anyway, saving around 40 KB of memory
		foreach((new \ReflectionClass(BlockTypeNames::class))->getConstants() as $value){
			if(is_string($value)){
				$uniqueNames[$value] = $value;
			}
		}

		foreach($palette as $i => $state){
			$meta = $metaMap[$i] ?? null;
			if($meta === null){
				throw new \InvalidArgumentException("Missing associated meta value for state $i (" . $state->toNbt() . ")");
			}
			if(!is_int($meta)){
				throw new \InvalidArgumentException("Invalid metaMap offset $i, expected int, got " . get_debug_type($meta));
			}
			$newState = $upgrader->upgrade($state);
			$uniqueName = $uniqueNames[$newState->getName()] ??= $newState->getName();
			$changed = !$newState->equals($state);
			$entries[$i] = new BlockStateDictionaryEntry($uniqueName, $newState->getStates(), $meta, $changed ? $state : null);

			//properties added by the upgrader with the same value in every state of the block are defaults
			$added = $changed ? array_diff_key($newState->getStates(), $state->getStates()) : [];
			if(!isset($addedPropertyDefaults[$uniqueName])){
				$addedPropertyDefaults[$uniqueName] = $added;
				continue;
			}
			foreach(Utils::stringifyKeys($addedPropertyDefaults[$uniqueName]) as $propertyName => $default){
				if(!isset($added[$propertyName]) || !$added[$propertyName]->equals($default)){
					unset($addedPropertyDefaults[$uniqueName][$propertyName]);
				}
			}
		}

		return new self($entries, array_filter($addedPropertyDefaults, fn(array $properties) => count($properties) !== 0), $networkIdsAreHashes);
	}

	public static function loadFromString(string $blockPaletteContents, string $metaMapContents, bool $networkIdsAreHashes = false) : self{
		return self::loadFromPalette(self::loadPaletteFromString($blockPaletteContents), $metaMapContents, $networkIdsAreHashes);
	}

}
