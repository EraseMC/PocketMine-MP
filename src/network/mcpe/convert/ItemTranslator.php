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

use pocketmine\data\bedrock\block\BlockStateDeserializeException;
use pocketmine\data\bedrock\item\BlockItemIdMap;
use pocketmine\data\bedrock\item\downgrade\ItemIdMetaDowngrader;
use pocketmine\data\bedrock\item\ItemDeserializer;
use pocketmine\data\bedrock\item\ItemSerializer;
use pocketmine\data\bedrock\item\ItemTypeDeserializeException;
use pocketmine\data\bedrock\item\ItemTypeSerializeException;
use pocketmine\data\bedrock\item\SavedItemData;
use pocketmine\item\Item;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\serializer\ItemTypeDictionary;
use pocketmine\utils\AssumptionFailedError;
use pocketmine\world\format\io\GlobalBlockStateHandlers;
use pocketmine\world\format\io\GlobalItemDataHandlers;

/**
 * This class handles translation between network item ID+metadata to PocketMine-MP internal ID+metadata and vice versa.
 */
final class ItemTranslator{
	public const NO_BLOCK_RUNTIME_ID = 0; //this is technically a valid block runtime ID, but is used to represent "no block" (derp mojang)

	public function __construct(
		private ItemTypeDictionary $itemTypeDictionary,
		private BlockStateDictionary $blockStateDictionary,
		private ItemSerializer $itemSerializer,
		private ItemDeserializer $itemDeserializer,
		private BlockItemIdMap $blockItemIdMap,
		private ItemIdMetaDowngrader $itemDataDowngrader,
		private bool $blockItemsUseLegacyMeta = false
	){}

	/**
	 * @return int[]|null
	 * @phpstan-return array{int, int, ?int}|null
	 */
	public function toNetworkIdQuiet(Item $item) : ?array{
		try{
			return $this->toNetworkId($item);
		}catch(ItemTypeSerializeException){
			return null;
		}
	}

	/**
	 * @return int[]
	 * @phpstan-return array{int, int, ?int}
	 *
	 * @throws ItemTypeSerializeException
	 */
	public function toNetworkId(Item $item) : array{
		//TODO: we should probably come up with a cache for this

		$itemData = $this->itemSerializer->serializeType($item);

		[$stringId, $meta] = $this->itemDataDowngrader->downgrade($itemData->getName(), $itemData->getMeta());
		$blockStateData = $itemData->getBlock();

		if($blockStateData !== null && $stringId !== $itemData->getName() && $this->blockItemIdMap->lookupBlockId($stringId) === null){
			//a downgraded name that isn't a blockitem here is a plain item on this protocol
			$blockStateData = null;
		}

		try {
			$numericId = $this->itemTypeDictionary->fromStringId($stringId);
		} catch (\InvalidArgumentException) {
			throw new ItemTypeSerializeException("Unknown item type " . $stringId);
		}

		if($blockStateData !== null){
			$blockRuntimeId = $this->blockStateDictionary->lookupStateIdFromData($blockStateData);
			if($blockRuntimeId === null){
				throw new AssumptionFailedError("Unmapped blockstate returned by blockstate serializer: " . $blockStateData->toNbt());
			}
		}else{
			$blockRuntimeId = null;
		}

		return [$numericId, $meta, $blockRuntimeId];
	}

	/**
	 * @throws ItemTypeSerializeException
	 */
	public function toNetworkNbt(Item $item) : CompoundTag{
		//TODO: this relies on the assumption that network item NBT is the same as disk item NBT, which may not always
		//be true - if we stick on an older world version while updating network version, this could be a problem (and
		//may be a problem for multi version implementations)
		return $this->itemSerializer->serializeStack($item, null, $this->itemDataDowngrader)->toNbt();
	}

	/**
	 * @throws TypeConversionException
	 */
	public function fromNetworkId(int $networkId, int $networkMeta, int $networkBlockRuntimeId) : Item{
		try{
			$stringId = $this->itemTypeDictionary->fromIntId($networkId);
		}catch(\InvalidArgumentException $e){
			//TODO: a quiet version of fromIntId() would be better than catching InvalidArgumentException
			throw TypeConversionException::wrap($e, "Invalid network itemstack ID $networkId");
		}

		if($this->blockItemsUseLegacyMeta){
			return $this->fromLegacyNetworkId($stringId, $networkMeta);
		}

		$blockStateData = null;
		if($this->blockItemIdMap->lookupBlockId($stringId) !== null){
			$blockStateData = $this->blockStateDictionary->generateCurrentDataFromStateId($networkBlockRuntimeId);
			if($blockStateData === null){
				throw new TypeConversionException("Blockstate runtimeID $networkBlockRuntimeId does not correspond to any known blockstate");
			}
		}elseif($networkBlockRuntimeId !== self::NO_BLOCK_RUNTIME_ID){
			throw new TypeConversionException("Item $stringId is not a blockitem, but runtime ID $networkBlockRuntimeId was provided");
		}

		[$stringId, $networkMeta] = GlobalItemDataHandlers::getUpgrader()->getIdMetaUpgrader()->upgrade($stringId, $networkMeta);

		//blocks sent as plain items are upgraded to blockitems, which need block data
		if($blockStateData === null){
			try{
				$blockStateData = GlobalItemDataHandlers::getUpgrader()->getBlockItemStateData($stringId);
			}catch(\InvalidArgumentException $e){
				throw TypeConversionException::wrap($e, "Invalid network itemstack data");
			}
		}

		try{
			return $this->itemDeserializer->deserializeType(new SavedItemData($stringId, $networkMeta, $blockStateData));
		}catch(ItemTypeDeserializeException $e){
			throw TypeConversionException::wrap($e, "Invalid network itemstack data");
		}
	}

	/**
	 * Before 1.16.220 item stacks carry no block runtime ID; block items select their block state with the legacy
	 * damage value instead.
	 *
	 * @throws TypeConversionException
	 */
	private function fromLegacyNetworkId(string $networkStringId, int $networkMeta) : Item{
		[$stringId, $meta] = GlobalItemDataHandlers::getUpgrader()->getIdMetaUpgrader()->upgrade($networkStringId, $networkMeta);

		$blockStateData = null;
		//the block item map and the palette both use the legacy (pre-flattening) names of the client's version
		if(($blockId = $this->blockItemIdMap->lookupBlockId($networkStringId)) !== null){
			$runtimeId = $this->blockStateDictionary->lookupStateIdFromOriginalIdMeta($blockId, $networkMeta) ??
				$this->blockStateDictionary->lookupStateIdFromOriginalIdMeta($blockId, 0);
			$blockStateData = $runtimeId !== null ? $this->blockStateDictionary->generateCurrentDataFromStateId($runtimeId) : null;
			if($blockStateData === null){
				try{
					$blockStateData = GlobalBlockStateHandlers::getUpgrader()->getBlockIdMetaUpgrader()->fromStringIdMeta($networkStringId, $networkMeta);
				}catch(BlockStateDeserializeException $e){
					throw TypeConversionException::wrap($e, "No block state for legacy block item $networkStringId:$networkMeta");
				}
			}
			$meta = 0;
		}

		try{
			return $this->itemDeserializer->deserializeType(new SavedItemData($stringId, $meta, $blockStateData));
		}catch(ItemTypeDeserializeException $e){
			throw TypeConversionException::wrap($e, "Invalid network itemstack data");
		}
	}

	public static function getItemSchemaId(int $protocolId) : int{
		return match($protocolId){
			ProtocolInfo::PROTOCOL_1_26_70 => 301,

			ProtocolInfo::PROTOCOL_1_26_60 => 291,

			ProtocolInfo::PROTOCOL_1_26_50 => 281,

			ProtocolInfo::PROTOCOL_1_26_45,
			ProtocolInfo::PROTOCOL_1_26_44,
			ProtocolInfo::PROTOCOL_1_26_40 => 271,

			ProtocolInfo::PROTOCOL_1_26_30,
			ProtocolInfo::PROTOCOL_1_26_20 => 261,

			ProtocolInfo::PROTOCOL_1_26_10,
			ProtocolInfo::PROTOCOL_1_26_0,
			ProtocolInfo::PROTOCOL_1_21_130,
			ProtocolInfo::PROTOCOL_1_21_124,
			ProtocolInfo::PROTOCOL_1_21_120,
			ProtocolInfo::PROTOCOL_1_21_111 => 251,

			ProtocolInfo::PROTOCOL_1_21_100 => 241,

			ProtocolInfo::PROTOCOL_1_21_93,
			ProtocolInfo::PROTOCOL_1_21_90,
			ProtocolInfo::PROTOCOL_1_21_80,
			ProtocolInfo::PROTOCOL_1_21_70,
			ProtocolInfo::PROTOCOL_1_21_60,
			ProtocolInfo::PROTOCOL_1_21_50 => 231,

			ProtocolInfo::PROTOCOL_1_21_40 => 221,

			ProtocolInfo::PROTOCOL_1_21_30 => 211,

			ProtocolInfo::PROTOCOL_1_21_20 => 201,

			ProtocolInfo::PROTOCOL_1_21_2,
			ProtocolInfo::PROTOCOL_1_21_0 => 191,

			ProtocolInfo::PROTOCOL_1_20_80 => 181,

			ProtocolInfo::PROTOCOL_1_20_70 => 171,

			ProtocolInfo::PROTOCOL_1_20_60 => 161,

			ProtocolInfo::PROTOCOL_1_20_50 => 151,

			ProtocolInfo::PROTOCOL_1_20_40,
			ProtocolInfo::PROTOCOL_1_20_30 => 141,

			ProtocolInfo::PROTOCOL_1_20_10 => 121,

			ProtocolInfo::PROTOCOL_1_20_0 => 111,
			ProtocolInfo::PROTOCOL_1_19_80 => 101,
			ProtocolInfo::PROTOCOL_1_19_70 => 91,
			ProtocolInfo::PROTOCOL_1_19_63,
			ProtocolInfo::PROTOCOL_1_19_60,
			ProtocolInfo::PROTOCOL_1_19_50,
			ProtocolInfo::PROTOCOL_1_19_40,
			ProtocolInfo::PROTOCOL_1_19_30 => 81,
			ProtocolInfo::PROTOCOL_1_19_21,
			ProtocolInfo::PROTOCOL_1_19_20,
			ProtocolInfo::PROTOCOL_1_19_10,
			ProtocolInfo::PROTOCOL_1_19_0,
			ProtocolInfo::PROTOCOL_1_18_30 => 71,
			ProtocolInfo::PROTOCOL_1_18_10 => 61,
			ProtocolInfo::PROTOCOL_1_18_0 => 51,
			ProtocolInfo::PROTOCOL_1_17_40,
			ProtocolInfo::PROTOCOL_1_17_30 => 41,
			ProtocolInfo::PROTOCOL_1_17_10,
			ProtocolInfo::PROTOCOL_1_17_0,
			ProtocolInfo::PROTOCOL_1_16_220,
			ProtocolInfo::PROTOCOL_1_16_210,
			ProtocolInfo::PROTOCOL_1_16_200 => 31,

			ProtocolInfo::PROTOCOL_1_16_100 => 21,

			ProtocolInfo::PROTOCOL_1_16_20,
			ProtocolInfo::PROTOCOL_1_16_0 => 11,

			default => throw new AssumptionFailedError("Unknown protocol ID $protocolId"),
		};
	}
}
