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

use Ramsey\Uuid\UuidInterface;
use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use pmmp\encoding\LE;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\MetadataProperty113;

final class AddPlayerPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x0C;

	public UuidInterface $uuid;
	public string $name = "";
	public int $entityUniqueId = 0;
	public int $entityRuntimeId = 0;
	public Vector3 $position;
	public Vector3 $velocity;
	public float $pitch = 0.0;
	public float $headYaw = 0.0;
	public float $yaw = 0.0;
	public ItemStack113 $heldItem;
	/** @var array<int, MetadataProperty113> */
	public array $metadata = [];

	/**
	 * @param array<int, MetadataProperty113> $metadata
	 */
	public static function create(UuidInterface $uuid, string $name, int $entityUniqueId, int $entityRuntimeId, Vector3 $position, Vector3 $velocity, float $pitch, float $headYaw, float $yaw, ItemStack113 $heldItem, array $metadata) : self{
		$result = new self();
		$result->uuid = $uuid;
		$result->name = $name;
		$result->entityUniqueId = $entityUniqueId;
		$result->entityRuntimeId = $entityRuntimeId;
		$result->position = $position;
		$result->velocity = $velocity;
		$result->pitch = $pitch;
		$result->headYaw = $headYaw;
		$result->yaw = $yaw;
		$result->heldItem = $heldItem;
		$result->metadata = $metadata;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->uuid = Serializer113::readUuid($in);
		$this->name = Serializer113::readString($in);
		$this->entityUniqueId = Serializer113::readUniqueId($in);
		$this->entityRuntimeId = Serializer113::readRuntimeId($in);
		$this->position = Serializer113::readVector3f($in);
		$this->velocity = Serializer113::readVector3f($in);
		$this->pitch = LE::readFloat($in);
		$this->headYaw = LE::readFloat($in);
		$this->yaw = LE::readFloat($in);
		$this->heldItem = Serializer113::readItem($in);
		$this->metadata = Serializer113::readMetadata($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeUuid($out, $this->uuid);
		Serializer113::writeString($out, $this->name);
		Serializer113::writeUniqueId($out, $this->entityUniqueId);
		Serializer113::writeRuntimeId($out, $this->entityRuntimeId);
		Serializer113::writeVector3f($out, $this->position);
		Serializer113::writeVector3f($out, $this->velocity);
		LE::writeFloat($out, $this->pitch);
		LE::writeFloat($out, $this->headYaw);
		LE::writeFloat($out, $this->yaw);
		Serializer113::writeItem($out, $this->heldItem);
		Serializer113::writeMetadata($out, $this->metadata);
	}
}
