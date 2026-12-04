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
use PHPUnit\Framework\TestCase;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\convert\TypeConverter;
use pocketmine\network\mcpe\legacy\v113\convert\BlockMap113;
use pocketmine\network\mcpe\legacy\v113\convert\EffectMap113;
use pocketmine\network\mcpe\legacy\v113\convert\EntityMap113;
use pocketmine\network\mcpe\legacy\v113\protocol\AddEntityPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\LevelEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MobEffectPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\SetEntityDataPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\SetEntityLinkPacket113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\AddActorPacket;
use pocketmine\network\mcpe\protocol\LevelEventPacket;
use pocketmine\network\mcpe\protocol\MobEffectPacket;
use pocketmine\network\mcpe\protocol\MoveActorAbsolutePacket;
use pocketmine\network\mcpe\protocol\RemoveActorPacket;
use pocketmine\network\mcpe\protocol\SetActorDataPacket;
use pocketmine\network\mcpe\protocol\SetActorLinkPacket;
use pocketmine\network\mcpe\protocol\types\entity\Attribute;
use pocketmine\network\mcpe\protocol\types\entity\EntityIds;
use pocketmine\network\mcpe\protocol\types\entity\EntityLink;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataFlags;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataProperties as Metadata;
use pocketmine\network\mcpe\protocol\types\entity\IntMetadataProperty;
use pocketmine\network\mcpe\protocol\types\entity\LongMetadataProperty;
use pocketmine\network\mcpe\protocol\types\entity\PropertySyncData;
use pocketmine\network\mcpe\protocol\types\LevelEvent;

final class CombatEntityTranslatorTest extends TestCase{
	public function testCombatActorTypesAndSpawn() : void{
		$session = new Legacy113Session($this->createMock(NetworkSession::class));
		$position = new Vector3(3, 10, 4);
		$velocity = new Vector3(0.25, 0.125, -0.5);
		$link = new EntityLink(50, 90, EntityLink::TYPE_RIDER, false, false, 0.0);
		foreach([
			EntityIds::ARROW => 80, EntityIds::ENDER_PEARL => 87, EntityIds::SPLASH_POTION => 86,
			EntityIds::FISHING_HOOK => 77, EntityIds::SNOWBALL => 81, EntityIds::EGG => 82,
			EntityIds::XP_ORB => 69, EntityIds::LIGHTNING_BOLT => 93, EntityIds::TNT => 65,
			EntityIds::ZOMBIE => 32, EntityIds::CHEST_BOAT => 90,
		] as $id => $expected){
			self::assertSame($expected, EntityMap113::toLegacy($id));
			$spawn = AddActorPacket::create(50, 5, $id, $position, $velocity, 25, 35, 40, 35, [
				new Attribute("minecraft:health", 0, 20, 15),
				new Attribute("minecraft:luck", 0, 10, 0),
			], [Metadata::OWNER_EID => new LongMetadataProperty(90)], new PropertySyncData([], []), [$link], null);
			[$buffer] = $session->encode($spawn);
			$actor = new AddEntityPacket113();
			$actor->decode(new ByteBufferReader($buffer));
			self::assertSame([50, 5, $expected], [$actor->entityUniqueId, $actor->entityRuntimeId, $actor->type]);
			self::assertEquals($position, $actor->position);
			self::assertEquals($velocity, $actor->velocity);
			self::assertSame(90, $actor->metadata[5]->value);
			self::assertCount(1, $actor->attributes);
			self::assertSame([0.0, 15.0, 20.0], [$actor->attributes[0]->min, $actor->attributes[0]->current, $actor->attributes[0]->max]);
			self::assertSame([50, 90, 1], [$actor->links[0]->from, $actor->links[0]->to, $actor->links[0]->type]);
		}

		[$buffer] = $session->encode(SetActorLinkPacket::create($link));
		$out = new SetEntityLinkPacket113();
		$out->decode(new ByteBufferReader($buffer));
		self::assertSame([50, 90, 1], [$out->from, $out->to, $out->type]);

		$unknown = AddActorPacket::create(70, 7, EntityIds::WARDEN, $position, null, 0, 0, 0, 0, [], [], new PropertySyncData([], []), [], null);
		self::assertNull(EntityMap113::toLegacy(EntityIds::WARDEN));
		self::assertSame([], $session->encode($unknown));
		self::assertSame([], $session->encode(MoveActorAbsolutePacket::create(7, $position, 0, 0, 0, 0)));
		self::assertSame([], $session->encode(RemoveActorPacket::create(70)));
		self::assertFalse($session->getEntityState()->isHidden(7));
	}

	public function testFallingBlockVariantUsesLegacyBlockData() : void{
		$session = new Legacy113Session($this->createMock(NetworkSession::class));
		$wool = VanillaBlocks::WOOL()->setColor(DyeColor::RED);
		$converter = TypeConverter::getInstance(BlockMap113::BASE_PROTOCOL);
		$state = $converter->getBlockTranslator()->internalIdToNetworkId($wool->getStateId());
		$metadata = [Metadata::VARIANT => new IntMetadataProperty($state)];
		$spawn = AddActorPacket::create(70, 7, EntityIds::FALLING_BLOCK, Vector3::zero(), null, 0, 0, 0, 0, [], $metadata, new PropertySyncData([], []), [], null);
		[$buffer] = $session->encode($spawn);
		$actor = new AddEntityPacket113();
		$actor->decode(new ByteBufferReader($buffer));
		self::assertSame(66, $actor->type);
		self::assertSame(35 | (14 << 8), $actor->metadata[2]->value);
	}

	public function testEffectPacketsAndParticles() : void{
		$session = new Legacy113Session($this->createMock(NetworkSession::class));
		foreach([1, 5, 6, 10, 19, 22, 24] as $id){
			self::assertSame($id, EffectMap113::toLegacy($id));
		}
		foreach([0, 25, 36] as $id){
			self::assertNull(EffectMap113::toLegacy($id));
		}
		foreach([MobEffectPacket::EVENT_ADD, MobEffectPacket::EVENT_MODIFY, MobEffectPacket::EVENT_REMOVE] as $event){
			[$buffer] = $session->encode(MobEffectPacket::create(7, $event, 19, 1, true, 600, 0, false));
			$effect = new MobEffectPacket113();
			$effect->decode(new ByteBufferReader($buffer));
			self::assertSame([7, $event, 19, 1, true, 600], [
				$effect->entityRuntimeId, $effect->event, $effect->effect, $effect->amplifier, $effect->particles, $effect->duration
			]);
		}
		self::assertSame([], $session->encode(MobEffectPacket::create(7, MobEffectPacket::EVENT_ADD, 36, 0, false, 1, 0, false)));

		$color = -16711936;
		[$buffer] = $session->encode(LevelEventPacket::create(LevelEvent::PARTICLE_SPLASH, 0xff00ff00, Vector3::zero()));
		$particle = new LevelEventPacket113();
		$particle->decode(new ByteBufferReader($buffer));
		self::assertSame([2002, $color], [$particle->event, $particle->data]);

		[$buffer] = $session->encode(SetActorDataPacket::create(7, [
			Metadata::POTION_COLOR => new IntMetadataProperty($color),
			Metadata::FLAGS => new LongMetadataProperty(1 << EntityMetadataFlags::ONFIRE),
		], new PropertySyncData([], []), 0));
		$metadata = new SetEntityDataPacket113();
		$metadata->decode(new ByteBufferReader($buffer));
		self::assertSame($color, $metadata->metadata[8]->value);
		self::assertSame(1, $metadata->metadata[0]->value);
	}
}
