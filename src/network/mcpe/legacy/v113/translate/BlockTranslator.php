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

namespace pocketmine\network\mcpe\legacy\v113\translate;

use pocketmine\block\tile\Chest;
use pocketmine\block\tile\Sign;
use pocketmine\block\tile\Tile;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\nbt\TreeRoot;
use pocketmine\network\mcpe\legacy\v113\convert\BlockMap113;
use pocketmine\network\mcpe\legacy\v113\convert\ItemMap113;
use pocketmine\network\mcpe\legacy\v113\convert\LevelEventMap113;
use pocketmine\network\mcpe\legacy\v113\convert\SoundMap113;
use pocketmine\network\mcpe\legacy\v113\protocol\BlockEntityDataPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\BlockEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\LevelSoundEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\PlayerActionPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\RemoveBlockPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\UpdateBlockPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\UseItemPacket113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\protocol\BlockActorDataPacket;
use pocketmine\network\mcpe\protocol\BlockEventPacket;
use pocketmine\network\mcpe\protocol\InventoryTransactionPacket;
use pocketmine\network\mcpe\protocol\LevelEventPacket;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\network\mcpe\protocol\PlayerActionPacket;
use pocketmine\network\mcpe\protocol\serializer\NetworkNbtSerializer;
use pocketmine\network\mcpe\protocol\types\BlockPosition;
use pocketmine\network\mcpe\protocol\types\inventory\ContainerIds;
use pocketmine\network\mcpe\protocol\types\inventory\HandSlot;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStackWrapper;
use pocketmine\network\mcpe\protocol\types\inventory\PredictedResult;
use pocketmine\network\mcpe\protocol\types\inventory\TriggerType;
use pocketmine\network\mcpe\protocol\types\inventory\UseItemTransactionData;
use pocketmine\network\mcpe\protocol\types\PlayerAction;
use pocketmine\network\mcpe\protocol\UpdateBlockPacket;
use pocketmine\network\mcpe\protocol\UpdateBlockSyncedPacket;
use pocketmine\player\Player;
use function explode;
use function in_array;
use function is_finite;

final class BlockTranslator implements Translator{
	private ?BlockMap113 $blocks = null;

	public function register(TranslatorRegistry $registry) : void{
		$registry->upgrade(RemoveBlockPacket113::class, self::removeBlock(...));
		$registry->upgrade(UseItemPacket113::class, self::useItem(...));
		$registry->ignore(LevelSoundEventPacket113::class, "InGamePacketHandler discards client sound; the server emits gameplay sounds");
		$registry->downgrade(UpdateBlockPacket::class, $this->updateBlock(...));
		$registry->downgrade(UpdateBlockSyncedPacket::class, $this->updateBlock(...));
		$registry->downgrade(LevelEventPacket::class, static function(LevelEventPacket $packet, Legacy113Session $session) : array{
			$legacy = LevelEventMap113::translate($packet);
			return $legacy !== null ? [$legacy] : [];
		});
		$registry->downgrade(LevelSoundEventPacket::class, static function(LevelSoundEventPacket $packet, Legacy113Session $session) : array{
			$legacy = SoundMap113::translate($packet);
			return $legacy !== null ? [$legacy] : [];
		});
		$registry->downgrade(BlockEventPacket::class, static fn(BlockEventPacket $packet, Legacy113Session $session) : array => [
			BlockEventPacket113::create(
				$packet->blockPosition, $packet->eventType,
				$packet->eventType === 1 && $packet->eventData === 1 ? 2 : $packet->eventData
			)
		]);
		$registry->downgrade(BlockActorDataPacket::class, self::tile(...));
	}

	public static function breakAction(PlayerActionPacket113 $packet, Legacy113Session $session) : ?PlayerActionPacket{
		$action = match($packet->action){
			PlayerActionPacket113::ACTION_START_BREAK => PlayerAction::START_BREAK,
			PlayerActionPacket113::ACTION_ABORT_BREAK => PlayerAction::ABORT_BREAK,
			PlayerActionPacket113::ACTION_STOP_BREAK => PlayerAction::STOP_BREAK,
			PlayerActionPacket113::ACTION_CONTINUE_BREAK => PlayerAction::CRACK_BREAK,
			default => null
		};
		$player = $session->getSession()->getPlayer();
		if($action === null || $player === null || !self::visibleHeight($packet->position)){
			return null;
		}
		$face = $packet->face;
		if($action === PlayerAction::START_BREAK || $action === PlayerAction::CRACK_BREAK){
			if(!in_array($face, Facing::ALL, true)){
				return null;
			}
			$session->getBlockInteractionState()->rememberBreak($packet->position, $face);
		}elseif(!in_array($face, Facing::ALL, true)){
			$face = $session->getBlockInteractionState()->breakFace($packet->position);
		}
		return PlayerActionPacket::create($player->getId(), $action, $packet->position, $packet->position, $face);
	}

	/** @return list<InventoryTransactionPacket> */
	private static function removeBlock(RemoveBlockPacket113 $packet, Legacy113Session $session) : array{
		$player = $session->getSession()->getPlayer();
		if($player === null || !self::visibleHeight($packet->position)){
			return [];
		}
		$state = $session->getBlockInteractionState();
		$face = $state->breakFace($packet->position);
		$state->clearBreak();
		return [self::transaction($player, $session, UseItemTransactionData::ACTION_BREAK_BLOCK, $packet->position, $face, $player->getPosition(), Vector3::zero())];
	}

	/** @return list<InventoryTransactionPacket> */
	private static function useItem(UseItemPacket113 $packet, Legacy113Session $session) : array{
		$network = $session->getSession();
		$player = $network->getPlayer();
		if($player === null){
			return [];
		}
		$inAir = $packet->face === -1 || $packet->face === 255;
		if(!$inAir && (!self::visibleHeight($packet->position) || !in_array($packet->face, Facing::ALL, true) || !self::finite($packet->click))){
			return [];
		}
		$inventory = $player->getInventory();
		if($packet->slot !== $inventory->getHeldItemIndex() && $inventory->isHotbarSlot($packet->slot) && $packet->item->id !== 0){
			// A repeated UseItem can name the newly selected slot without another MobEquipment packet.
			// Accept the selection only if the server still has the same item in that slot.
			$item = $inventory->getItem($packet->slot);
			$wire = ItemMap113::toLegacy($item);
			if($wire->id === $packet->item->id && $wire->meta === $packet->item->meta){
				$stack = ItemStackWrapper::legacy($network->getTypeConverter()->coreItemStackToNet($item));
				$network->handleUpgradedPacket(MobEquipmentPacket::create($player->getId(), $stack, $packet->slot, $packet->slot, ContainerIds::INVENTORY));
				if($inventory->getHeldItemIndex() !== $packet->slot){
					return [];
				}
			}
		}
		if($inAir){
			// The rotation of this client tick follows in MovePlayer; throw along it, not along the previous one.
			$position = $packet->position;
			$session->deferAirUse(static function() use ($player, $session, $position) : array{
				if($player->isUsingItem()){
					return []; // UseItem starts the action; EntityEvent/PlayerAction finishes it.
				}
				return [self::transaction(
					$player, $session, UseItemTransactionData::ACTION_CLICK_AIR, $position, -1,
					$player->getPosition(), Vector3::zero()
				)];
			});
			return [];
		}
		$playerPosition = self::finite($packet->playerPosition) ? $packet->playerPosition : $player->getPosition();
		return [self::transaction(
			$player, $session, UseItemTransactionData::ACTION_CLICK_BLOCK, $packet->position, $packet->face,
			$playerPosition, $packet->click
		)];
	}

	public static function finishConsumption(Player $player, Legacy113Session $session) : InventoryTransactionPacket{
		return self::transaction(
			$player, $session, UseItemTransactionData::ACTION_CLICK_AIR, new BlockPosition(0, 0, 0),
			-1, $player->getPosition(), Vector3::zero()
		);
	}

	private static function transaction(
		Player $player,
		Legacy113Session $session,
		int $action,
		BlockPosition $position,
		int $face,
		Vector3 $playerPosition,
		Vector3 $click
	) : InventoryTransactionPacket{
		$inventory = $player->getInventory();
		$converter = $session->getSession()->getTypeConverter();
		$runtimeId = 0;
		if($action !== UseItemTransactionData::ACTION_CLICK_AIR){
			$block = $player->getWorld()->getBlockAt($position->getX(), $position->getY(), $position->getZ());
			$runtimeId = $converter->getBlockTranslator()->internalIdToNetworkId($block->getStateId());
		}
		return InventoryTransactionPacket::create(0, null, UseItemTransactionData::new(
			[], $action, TriggerType::PLAYER_INPUT, $position, $face, $inventory->getHeldItemIndex(), HandSlot::MAINHAND,
			ItemStackWrapper::legacy($converter->coreItemStackToNet($inventory->getItemInHand())),
			$playerPosition, $click, $runtimeId, PredictedResult::SUCCESS, 0
		));
	}

	private static function visibleHeight(BlockPosition $position) : bool{
		return $position->getY() >= 0 && $position->getY() < 256;
	}

	private static function finite(Vector3 $position) : bool{
		return is_finite($position->x) && is_finite($position->y) && is_finite($position->z);
	}

	/** @return list<UpdateBlockPacket113> */
	private function updateBlock(UpdateBlockPacket $packet, Legacy113Session $session) : array{
		if($packet->dataLayerId !== UpdateBlockPacket::DATA_LAYER_NORMAL || !self::visibleHeight($packet->blockPosition)){
			return [];
		}
		$legacy = ($this->blocks ??= new BlockMap113())->toLegacy($packet->blockRuntimeId);
		return [UpdateBlockPacket113::create($packet->blockPosition, $legacy >> 4, (($packet->flags & 15) << 4) | ($legacy & 15))];
	}

	/** @return list<BlockEntityDataPacket113> */
	private static function tile(BlockActorDataPacket $packet, Legacy113Session $session) : array{
		$position = $packet->blockPosition;
		if(!self::visibleHeight($position)){
			return [];
		}
		$source = $packet->nbt->getRoot();
		$id = $source->getString(Tile::TAG_ID, "");
		$legacy = CompoundTag::create()
			->setString(Tile::TAG_ID, $id)
			->setInt(Tile::TAG_X, $position->getX())
			->setInt(Tile::TAG_Y, $position->getY())
			->setInt(Tile::TAG_Z, $position->getZ());
		if($id === "Sign"){
			$front = $source->getCompoundTag(Sign::TAG_FRONT_TEXT);
			$lines = explode("\n", ($front ?? $source)->getString(Sign::TAG_TEXT_BLOB, ""), 5);
			for($i = 1; $i <= 4; ++$i){
				$key = "Text" . $i;
				$legacy->setString($key, $source->getString($key, $lines[$i - 1] ?? ""));
			}
		}elseif($id === "Chest"){
			$x = $source->getTag(Chest::TAG_PAIRX);
			$z = $source->getTag(Chest::TAG_PAIRZ);
			if($x instanceof IntTag && $z instanceof IntTag){
				$legacy->setTag(Chest::TAG_PAIRX, $x)->setTag(Chest::TAG_PAIRZ, $z);
			}
			if(($name = $source->getTag("CustomName")) instanceof StringTag){
				$legacy->setTag("CustomName", $name);
			}
		}else{
			return [];
		}
		$nbt = (new NetworkNbtSerializer())->write(new TreeRoot($legacy));
		return [BlockEntityDataPacket113::create($position, $nbt)];
	}
}
