<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\translate;

use pmmp\encoding\ByteBufferReader;
use pocketmine\snooze\SleeperHandler;
use PHPUnit\Framework\TestCase;
use pocketmine\network\FilterNoisyPacketException;
use pocketmine\inventory\PlayerInventory;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\convert\TypeConverter;
use pocketmine\network\mcpe\handler\DeathPacketHandler;
use pocketmine\network\mcpe\handler\InGamePacketHandler;
use pocketmine\network\mcpe\InventoryManager;
use pocketmine\network\mcpe\legacy\v113\convert\BlockMap113;
use pocketmine\network\mcpe\legacy\v113\protocol\AnimatePacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetContentPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\EntityEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\InteractPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MovePlayerPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\PlayerActionPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\RespawnPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\SetEntityMotionPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use pocketmine\network\mcpe\legacy\v113\protocol\UpdateAttributesPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\UseItemPacket113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\ActorEventPacket;
use pocketmine\network\mcpe\protocol\ClientboundPacket;
use pocketmine\network\mcpe\protocol\DeathInfoPacket;
use pocketmine\network\mcpe\protocol\InventoryContentPacket;
use pocketmine\network\mcpe\protocol\InventoryTransactionPacket;
use pocketmine\network\mcpe\protocol\MovePlayerPacket;
use pocketmine\network\mcpe\protocol\PlayerActionPacket;
use pocketmine\network\mcpe\protocol\PlayerAuthInputPacket;
use pocketmine\network\mcpe\protocol\RespawnPacket;
use pocketmine\network\mcpe\protocol\ServerboundPacket;
use pocketmine\network\mcpe\protocol\SetActorMotionPacket;
use pocketmine\network\mcpe\protocol\types\ActorEvent;
use pocketmine\network\mcpe\protocol\types\BlockPosition;
use pocketmine\network\mcpe\protocol\types\entity\UpdateAttribute;
use pocketmine\network\mcpe\protocol\types\inventory\ContainerIds;
use pocketmine\network\mcpe\protocol\types\inventory\FullContainerName;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStack;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStackWrapper;
use pocketmine\network\mcpe\protocol\types\inventory\ReleaseItemTransactionData;
use pocketmine\network\mcpe\protocol\types\inventory\UseItemOnEntityTransactionData;
use pocketmine\network\mcpe\protocol\types\inventory\UseItemTransactionData;
use pocketmine\network\mcpe\protocol\types\PlayerAction;
use pocketmine\network\mcpe\protocol\types\PlayerAuthInputFlags;
use pocketmine\network\mcpe\protocol\UpdateAttributesPacket;
use pocketmine\player\Player;
use pocketmine\Server;
use pocketmine\world\Position;
use pocketmine\world\World;
use function array_fill;
use function array_push;
use function array_slice;

final class CombatTranslatorTest extends TestCase{
	public function testAttackInteractAndUnmatchedSwings() : void{
		$world = $this->createMock(World::class);
		$world->method("isLoaded")->willReturn(true);
		$player = $this->createMock(CombatTranslatorTestPlayer::class);
		$position = new Position(4, 65, 8, $world);
		$player->method("getPosition")->willReturn($position);
		$player->method("getId")->willReturn(42);
		$player->method("isAlive")->willReturn(true);
		$inventory = new PlayerInventory($player);
		$inventory->setHeldItemIndex(2);
		$inventory->setItemInHand(VanillaItems::DIAMOND_SWORD());
		$player->method("getInventory")->willReturn($inventory);
		$sleeper = new SleeperHandler();
		$server = $this->createMock(Server::class);
		$server->method("getTickSleeper")->willReturn($sleeper);
		$player->method("getServer")->willReturn($server);
		$converter = TypeConverter::getInstance(BlockMap113::BASE_PROTOCOL);
		$network = $this->createMock(NetworkSession::class);
		$network->method("getPlayer")->willReturn($player);
		$network->method("getHandler")->willReturn($this->createMock(InGamePacketHandler::class));
		$network->method("getTypeConverter")->willReturn($converter);
		$network->method("isConnected")->willReturn(true);
		$received = [];
		$network->method("handleUpgradedPacket")->willReturnCallback(static function(ServerboundPacket $packet) use (&$received) : void{
			$received[] = $packet;
		});
		$session = new Legacy113Session($network);
		$session->markReady();
		$move = MovePlayerPacket113::create(42, $position->add(0, 1.62, 0), 0, 0, 0, MovePlayerPacket113::MODE_NORMAL, true, 0, 0, 0);
		$session->handleBuffer($session->encodePacket($move));
		$received = [];

		$interact = new InteractPacket113();
		$interact->target = 51;
		$interact->action = InteractPacket113::ACTION_LEFT_CLICK;
		$swing = $session->encodePacket(AnimatePacket113::create(AnimatePacket113::ACTION_SWING_ARM, 42, 0));
		$attack = $session->encodePacket($interact);
		foreach([[$swing, $attack], [$attack, $swing]] as $pair){
			foreach($pair as $buffer){
				$session->handleBuffer($buffer);
			}
			$sleeper->processNotifications();
		}
		$interact->action = InteractPacket113::ACTION_RIGHT_CLICK;
		$session->handleBuffer($session->encodePacket($interact));
		$interact->action = InteractPacket113::ACTION_MOUSEOVER;
		try{
			$session->handleBuffer($session->encodePacket($interact));
			self::fail("Hover must be filtered as noise");
		}catch(FilterNoisyPacketException){
		}
		self::assertCount(3, $received);
		foreach([UseItemOnEntityTransactionData::ACTION_ATTACK, UseItemOnEntityTransactionData::ACTION_ATTACK, UseItemOnEntityTransactionData::ACTION_INTERACT] as $i => $action){
			$packet = $received[$i];
			self::assertInstanceOf(InventoryTransactionPacket::class, $packet);
			$data = $packet->trData;
			self::assertInstanceOf(UseItemOnEntityTransactionData::class, $data);
			self::assertSame([$action, 51, 2], [$data->getActionType(), $data->getActorRuntimeId(), $data->getHotbarSlot()]);
			self::assertEquals($position, $data->getPlayerPosition());
			self::assertEquals(Vector3::zero(), $data->getClickPosition());
			self::assertEquals($converter->coreItemStackToNet($inventory->getItemInHand()), $data->getItemInHand()->getItemStack());
		}

		$received = [];
		$session->handleBuffer($swing);
		$session->handleBuffer($swing);
		$sleeper->processNotifications();
		self::assertCount(3, $received);
		foreach([true, false, true] as $i => $missed){
			$input = $received[$i];
			self::assertInstanceOf(PlayerAuthInputPacket::class, $input);
			self::assertSame($missed, $input->getInputFlags()->get(PlayerAuthInputFlags::MISSED_SWING));
		}
	}

	public function testFoodPotionAndBowUseAuthoritativeStacks() : void{
		$player = $this->createMock(CombatTranslatorTestPlayer::class);
		$player->method("isAlive")->willReturn(true);
		$world = $this->createMock(World::class);
		$world->method("isLoaded")->willReturn(true);
		$player->method("getPosition")->willReturn(new Position(4, 65, 8, $world));
		$eye = new Vector3(4, 66.625, 8);
		$player->method("getEyePos")->willReturn($eye);
		$using = false;
		$player->method("isUsingItem")->willReturnCallback(static function() use (&$using) : bool{ return $using; });
		$inventory = new PlayerInventory($player);
		$inventory->setHeldItemIndex(4);
		$player->method("getInventory")->willReturn($inventory);
		$converter = TypeConverter::getInstance(BlockMap113::BASE_PROTOCOL);
		$network = $this->createMock(NetworkSession::class);
		$network->method("getPlayer")->willReturn($player);
		$network->method("getTypeConverter")->willReturn($converter);
		$network->method("isConnected")->willReturn(true);
		$received = [];
		$network->method("handleUpgradedPacket")->willReturnCallback(static function(ServerboundPacket $packet) use (&$received, &$using) : void{
			$received[] = $packet;
			$using = !$using;
		});
		$session = new Legacy113Session($network);
		$use = new UseItemPacket113();
		$use->position = new BlockPosition(0, 0, 0);
		$use->face = -1;
		$use->click = $use->playerPosition = Vector3::zero();
		$use->item = new ItemStack113(262, 0, 64);
		$useBuffer = $session->encodePacket($use);
		$eat = $session->encodePacket(EntityEventPacket113::create(42, EntityEventPacket113::USE_ITEM, 0));
		$release = new PlayerActionPacket113();
		$release->action = PlayerActionPacket113::ACTION_RELEASE_ITEM;
		$release->position = $use->position;
		$releaseBuffer = $session->encodePacket($release);

		foreach([VanillaItems::GOLDEN_APPLE(), VanillaItems::POTION(), VanillaItems::BOW()] as $index => $item){
			$inventory->setItemInHand($item);
			$bow = $item->getTypeId() === VanillaItems::BOW()->getTypeId();
			$session->handleBuffer($eat); // An event without UseItem cannot start or complete consumption.
			$session->handleBuffer($useBuffer);
			$session->handleBuffer($useBuffer);
			$session->handleBuffer($bow ? $releaseBuffer : $eat);
			$session->handleBuffer($eat);
			self::assertCount(($index + 1) * 2, $received);
			$transactions = array_slice($received, $index * 2, 2);
			foreach($transactions as $packet){
				self::assertInstanceOf(InventoryTransactionPacket::class, $packet);
				$data = $packet->trData;
				if($data instanceof UseItemTransactionData){
					self::assertSame(UseItemTransactionData::ACTION_CLICK_AIR, $data->getActionType());
				}else{
					self::assertInstanceOf(ReleaseItemTransactionData::class, $data);
					self::assertSame(ReleaseItemTransactionData::ACTION_RELEASE, $data->getActionType());
					self::assertEquals($eye, $data->getHeadPosition());
				}
				self::assertSame(4, $data->getHotbarSlot());
				self::assertEquals($converter->coreItemStackToNet($item), $data->getItemInHand()->getItemStack());
			}
			self::assertInstanceOf(InventoryTransactionPacket::class, $transactions[0]);
			self::assertInstanceOf(InventoryTransactionPacket::class, $transactions[1]);
			self::assertInstanceOf(UseItemTransactionData::class, $transactions[0]->trData);
			self::assertInstanceOf($bow ? ReleaseItemTransactionData::class : UseItemTransactionData::class, $transactions[1]->trData);
		}
	}

	public function testDeathHandlerAndLegacyRespawnButton() : void{
		$player = $this->createMock(CombatTranslatorTestPlayer::class);
		$player->method("getId")->willReturn(42);
		$world = $this->createMock(World::class);
		$world->method("isLoaded")->willReturn(true);
		$player->method("getSpawn")->willReturn(new Position(8, 64, 10, $world));
		$eye = new Vector3(8, 65.625, 10);
		$player->method("getOffsetPosition")->willReturn($eye);
		$player->expects(self::once())->method("respawn");
		$network = $this->createMock(NetworkSession::class);
		$network->method("getPlayer")->willReturn($player);
		$network->method("isConnected")->willReturn(true);
		$handler = new DeathPacketHandler($player, $network, $this->createMock(InventoryManager::class), "Player died");
		$network->method("getHandler")->willReturn($handler);
		$session = new Legacy113Session($network);
		$out = [];
		$network->method("sendDataPacket")->willReturnCallback(static function(ClientboundPacket $packet) use ($session, &$out) : bool{
			array_push($out, ...$session->encode($packet));
			return true;
		});
		$network->expects(self::once())->method("handleUpgradedPacket")->willReturnCallback(static function(ServerboundPacket $packet) use ($handler) : void{
			self::assertInstanceOf(PlayerActionPacket::class, $packet);
			self::assertSame([42, PlayerAction::RESPAWN], [$packet->actorRuntimeId, $packet->action]);
			self::assertTrue($packet->handle($handler));
		});

		[$buffer] = $session->encode(ActorEventPacket::create(42, ActorEvent::DEATH_ANIMATION, 0, null));
		$death = new EntityEventPacket113();
		$death->decode(new ByteBufferReader($buffer));
		self::assertSame(EntityEventPacket113::DEATH_ANIMATION, $death->event);
		$handler->setUp();
		self::assertCount(1, $out);
		$respawn = new RespawnPacket113();
		$respawn->decode(new ByteBufferReader($out[0]));
		self::assertEquals($eye, $respawn->position);
		self::assertSame([], $session->encode(RespawnPacket::create($eye, RespawnPacket::READY_TO_SPAWN, 42)));
		self::assertSame([], $session->encode(DeathInfoPacket::create("Player died", [])));

		$action = new PlayerActionPacket113();
		$action->entityRuntimeId = 99;
		$action->action = PlayerActionPacket113::ACTION_RESPAWN;
		$action->position = new BlockPosition(0, 0, 0);
		$session->handleBuffer($session->encodePacket($action));

		[$buffer] = $session->encode(MovePlayerPacket::simple(42, $eye, 10, 20, 20, MovePlayerPacket::MODE_TELEPORT, false, 0, 0));
		$teleport = new MovePlayerPacket113();
		$teleport->decode(new ByteBufferReader($buffer));
		self::assertEqualsWithDelta($eye->subtract(0, 1.62, 0), $teleport->position, 0.0001);
		self::assertSame(MovePlayerPacket113::MODE_TELEPORT, $teleport->mode);
		[$buffer] = $session->encode(UpdateAttributesPacket::create(42, [
			new UpdateAttribute("minecraft:health", 0, 24, 24, 0, 20, 20, []),
			new UpdateAttribute("minecraft:player.hunger", 0, 20, 20, 0, 20, 20, []),
			new UpdateAttribute("minecraft:player.saturation", 0, 20, 5, 0, 20, 5, []),
			new UpdateAttribute("minecraft:player.level", 0, 24791, 4, 0, 24791, 0, []),
			new UpdateAttribute("minecraft:player.experience", 0, 1, 0.5, 0, 1, 0, []),
			new UpdateAttribute("minecraft:luck", 0, 10, 0, 0, 10, 0, []),
		], 0));
		$attributes = new UpdateAttributesPacket113();
		$attributes->decode(new ByteBufferReader($buffer));
		self::assertCount(5, $attributes->attributes);
		self::assertSame(24.0, $attributes->attributes[0]->current);
		self::assertSame(24.0, $attributes->attributes[0]->max);
		self::assertSame(5.0, $attributes->attributes[2]->current);
		self::assertSame(0.5, $attributes->attributes[4]->current);
		$air = ItemStackWrapper::legacy(ItemStack::null());
		[$buffer] = $session->encode(InventoryContentPacket::create(
			ContainerIds::INVENTORY, array_fill(0, 36, $air), new FullContainerName(0, null), 0, $air
		));
		$snapshot = new ContainerSetContentPacket113();
		$snapshot->decode(new ByteBufferReader($buffer));
		self::assertSame(0, $snapshot->windowId);
		self::assertSame(0, $snapshot->slots[0]->id);

		$velocity = new Vector3(0.25, 0.5, -0.25);
		[$buffer] = $session->encode(SetActorMotionPacket::create(42, $velocity, 0));
		$motion = new SetEntityMotionPacket113();
		$motion->decode(new ByteBufferReader($buffer));
		self::assertSame(42, $motion->entityRuntimeId);
		self::assertEquals($velocity, $motion->velocity);
	}
}

class CombatTranslatorTestPlayer extends Player{
	public function __destruct(){}
}
