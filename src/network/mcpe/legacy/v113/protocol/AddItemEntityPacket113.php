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
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\MetadataProperty113;

final class AddItemEntityPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x0F;

	public int $entityUniqueId = 0;
	public int $entityRuntimeId = 0;
	public ItemStack113 $item;
	public Vector3 $position;
	public Vector3 $velocity;
	/** @var array<int, MetadataProperty113> */
	public array $metadata = [];

	/**
	 * @param array<int, MetadataProperty113> $metadata
	 */
	public static function create(int $entityUniqueId, int $entityRuntimeId, ItemStack113 $item, Vector3 $position, Vector3 $velocity, array $metadata) : self{
		$result = new self();
		$result->entityUniqueId = $entityUniqueId;
		$result->entityRuntimeId = $entityRuntimeId;
		$result->item = $item;
		$result->position = $position;
		$result->velocity = $velocity;
		$result->metadata = $metadata;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->entityUniqueId = Serializer113::readUniqueId($in);
		$this->entityRuntimeId = Serializer113::readRuntimeId($in);
		$this->item = Serializer113::readItem($in);
		$this->position = Serializer113::readVector3f($in);
		$this->velocity = Serializer113::readVector3f($in);
		$this->metadata = Serializer113::readMetadata($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeUniqueId($out, $this->entityUniqueId);
		Serializer113::writeRuntimeId($out, $this->entityRuntimeId);
		Serializer113::writeItem($out, $this->item);
		Serializer113::writeVector3f($out, $this->position);
		Serializer113::writeVector3f($out, $this->velocity);
		Serializer113::writeMetadata($out, $this->metadata);
	}
}
