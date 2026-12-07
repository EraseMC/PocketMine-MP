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

namespace pocketmine\network\mcpe\legacy\v113\protocol;

use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use pmmp\encoding\LE;
use pmmp\encoding\VarInt;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\EntityAttribute113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\EntityLink113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\MetadataProperty113;

final class AddEntityPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x0D;

	public const TYPE_CHICKEN = 10;
	public const TYPE_COW = 11;
	public const TYPE_PIG = 12;
	public const TYPE_SHEEP = 13;
	public const TYPE_WOLF = 14;
	public const TYPE_VILLAGER = 15;
	public const TYPE_MOOSHROOM = 16;
	public const TYPE_SQUID = 17;
	public const TYPE_RABBIT = 18;
	public const TYPE_ID_BAT = 19;
	public const TYPE_IRON_GOLEM = 20;
	public const TYPE_SNOW_GOLEM = 21;
	public const TYPE_OCELOT = 22;
	public const TYPE_ID_HORSE = 23;
	public const TYPE_ID_DONKEY = 24;
	public const TYPE_ID_MULE = 25;
	public const TYPE_ID_SKELETON_HORSE = 26;
	public const TYPE_ID_ZOMBIE_HORSE = 27;
	public const TYPE_ID_POLAR_BEAR = 28;
	public const TYPE_ID_LLAMA = 29;
	public const TYPE_ZOMBIE = 32;
	public const TYPE_CREEPER = 33;
	public const TYPE_SKELETON = 34;
	public const TYPE_SPIDER = 35;
	public const TYPE_PIG_ZOMBIE = 36;
	public const TYPE_ID_SLIME = 37;
	public const TYPE_ENDERMAN = 38;
	public const TYPE_SILVERFISH = 39;
	public const TYPE_CAVE_SPIDER = 40;
	public const TYPE_GHAST = 41;
	public const TYPE_ID_MAGMA_CUBE = 42;
	public const TYPE_BLAZE = 43;
	public const TYPE_ZOMBIE_VILLAGER = 44;
	public const TYPE_ID_WITCH = 45;
	public const TYPE_ID_STRAY = 46;
	public const TYPE_ID_HUSK = 47;
	public const TYPE_ID_WITHER_SKELETON = 48;
	public const TYPE_ID_GUARDIAN = 49;
	public const TYPE_ID_ELDER_GUARDIAN = 50;
	public const TYPE_ID_NPC = 51;
	public const TYPE_ID_WITHER = 52;
	public const TYPE_ID_ENDER_DRAGON = 53;
	public const TYPE_ID_SHULKER = 54;
	public const TYPE_ID_ENDERMITE = 55;
	public const TYPE_ID_AGENT = 56;
	public const TYPE_ID_VINDICATOR = 57;
	public const TYPE_ID_CAMERA = 62;
	public const TYPE_ID_PLAYER = 63;
	public const TYPE_ITEM = 64;
	public const TYPE_PRIMED_TNT = 65;
	public const TYPE_FALLING_SAND = 66;
	public const TYPE_ID_MOVING_BLOCK = 67;
	public const TYPE_ID_EXP_BOTTLE = 68;
	public const TYPE_ID_EXP_ORB = 69;
	public const TYPE_ID_EYE_OF_ENDER_SIGNAL = 70;
	public const TYPE_ID_ENDER_CRYSTAL = 71;
	public const TYPE_ID_SHULKER_BULLET = 76;
	public const TYPE_FISHING_HOOK = 77;
	public const TYPE_ID_CHALKBOARD = 78;
	public const TYPE_ID_DRAGON_FIREBALL = 79;
	public const TYPE_ARROW = 80;
	public const TYPE_SNOWBALL = 81;
	public const TYPE_EGG = 82;
	public const TYPE_ID_PAINTING = 83;
	public const TYPE_ID_MINECART = 84;
	public const TYPE_FIRE_BALL = 85;
	public const TYPE_ID_SPLASH_POTION = 86;
	public const TYPE_ID_ENDER_PERL = 87;
	public const TYPE_ID_LEASH_KNOT = 88;
	public const TYPE_ID_WITHER_SKULL = 89;
	public const TYPE_ID_BOAT = 90;
	public const TYPE_ID_WITHER_SKULL_DANGEROUS = 91;
	public const TYPE_ID_LIGHTNING_BOLT = 93;
	public const TYPE_ID_SMALL_FIREBALL = 94;
	public const TYPE_ID_AREA_EFFECT_CLOUD = 95;
	public const TYPE_ID_MINECART_HOPPER = 96;
	public const TYPE_ID_MINECART_TNT = 97;
	public const TYPE_ID_MINECART_CHEST = 98;
	public const TYPE_ID_MINECART_COMMAND_BLOCK = 100;
	public const TYPE_ID_LINGERING_POTION = 101;
	public const TYPE_ID_LLAMA_SPLIT = 102;
	public const TYPE_ID_EVOCATION_FANGS = 103;
	public const TYPE_ID_EVOKER = 104;
	public const TYPE_ID_VEX = 105;

	public int $entityUniqueId = 0;
	public int $entityRuntimeId = 0;
	public int $type = 0;
	public Vector3 $position;
	public Vector3 $velocity;
	public float $pitch = 0.0;
	public float $yaw = 0.0;
	/** @var list<EntityAttribute113> */
	public array $attributes = [];
	/** @var array<int, MetadataProperty113> */
	public array $metadata = [];
	/** @var list<EntityLink113> */
	public array $links = [];

	/**
	 * @param list<EntityAttribute113> $attributes
	 * @param array<int, MetadataProperty113> $metadata
	 * @param list<EntityLink113> $links
	 */
	public static function create(int $entityUniqueId, int $entityRuntimeId, int $type, Vector3 $position, Vector3 $velocity, float $pitch, float $yaw, array $attributes, array $metadata, array $links) : self{
		$result = new self();
		$result->entityUniqueId = $entityUniqueId;
		$result->entityRuntimeId = $entityRuntimeId;
		$result->type = $type;
		$result->position = $position;
		$result->velocity = $velocity;
		$result->pitch = $pitch;
		$result->yaw = $yaw;
		$result->attributes = $attributes;
		$result->metadata = $metadata;
		$result->links = $links;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->entityUniqueId = Serializer113::readUniqueId($in);
		$this->entityRuntimeId = Serializer113::readRuntimeId($in);
		$this->type = VarInt::readUnsignedInt($in);
		$this->position = Serializer113::readVector3f($in);
		$this->velocity = Serializer113::readVector3f($in);
		$this->pitch = LE::readFloat($in);
		$this->yaw = LE::readFloat($in);
		$this->attributes = Serializer113::readList($in, VarInt::readUnsignedInt($in), Serializer113::readEntityAttribute(...));
		$this->metadata = Serializer113::readMetadata($in);
		$this->links = Serializer113::readList($in, VarInt::readUnsignedInt($in), Serializer113::readEntityLink(...));
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeUniqueId($out, $this->entityUniqueId);
		Serializer113::writeRuntimeId($out, $this->entityRuntimeId);
		VarInt::writeUnsignedInt($out, $this->type);
		Serializer113::writeVector3f($out, $this->position);
		Serializer113::writeVector3f($out, $this->velocity);
		LE::writeFloat($out, $this->pitch);
		LE::writeFloat($out, $this->yaw);
		Serializer113::writeList($out, $this->attributes, Serializer113::writeEntityAttribute(...));
		Serializer113::writeMetadata($out, $this->metadata);
		Serializer113::writeList($out, $this->links, Serializer113::writeEntityLink(...));
	}
}
