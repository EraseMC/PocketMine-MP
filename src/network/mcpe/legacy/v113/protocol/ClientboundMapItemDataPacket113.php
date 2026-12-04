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

use pmmp\encoding\Byte;
use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use pmmp\encoding\VarInt;
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\Decoration113;

final class ClientboundMapItemDataPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x43;

	public const BITFLAG_TEXTURE_UPDATE = 0x02;
	public const BITFLAG_DECORATION_UPDATE = 0x04;

	public int $mapId = 0;
	public int $flags = 0;
	/** @var list<int> */
	public array $entityIds = [];
	public int $scale = 0;
	/** @var list<Decoration113> */
	public array $decorations = [];
	public int $width = 0;
	public int $height = 0;
	public int $xOffset = 0;
	public int $yOffset = 0;
	/** @var list<int> */
	public array $colors = [];

	/**
	 * @param list<int> $entityIds
	 * @param list<Decoration113> $decorations
	 * @param list<int> $colors
	 */
	public static function create(int $mapId, int $flags, array $entityIds, int $scale, array $decorations, int $width, int $height, int $xOffset, int $yOffset, array $colors) : self{
		$result = new self();
		$result->mapId = $mapId;
		$result->flags = $flags;
		$result->entityIds = $entityIds;
		$result->scale = $scale;
		$result->decorations = $decorations;
		$result->width = $width;
		$result->height = $height;
		$result->xOffset = $xOffset;
		$result->yOffset = $yOffset;
		$result->colors = $colors;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->mapId = Serializer113::readUniqueId($in);
		$this->flags = VarInt::readUnsignedInt($in);
		if(($this->flags & 8) !== 0){
			$this->entityIds = Serializer113::readList($in, VarInt::readUnsignedInt($in), Serializer113::readUniqueId(...));
		}
		if(($this->flags & 6) !== 0){
			$this->scale = Byte::readUnsigned($in);
		}
		if(($this->flags & 4) !== 0){
			$this->decorations = Serializer113::readList($in, VarInt::readUnsignedInt($in), Serializer113::readDecoration(...));
		}
		if(($this->flags & 2) !== 0){
			$this->width = VarInt::readSignedInt($in);
			$this->height = VarInt::readSignedInt($in);
			$this->xOffset = VarInt::readSignedInt($in);
			$this->yOffset = VarInt::readSignedInt($in);
			$this->colors = Serializer113::readPixels($in, $this->width, $this->height);
		}
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeUniqueId($out, $this->mapId);
		VarInt::writeUnsignedInt($out, $this->flags);
		if(($this->flags & 8) !== 0){
			Serializer113::writeList($out, $this->entityIds, Serializer113::writeUniqueId(...));
		}
		if(($this->flags & 6) !== 0){
			Byte::writeUnsigned($out, $this->scale);
		}
		if(($this->flags & 4) !== 0){
			Serializer113::writeList($out, $this->decorations, Serializer113::writeDecoration(...));
		}
		if(($this->flags & 2) !== 0){
			VarInt::writeSignedInt($out, $this->width);
			VarInt::writeSignedInt($out, $this->height);
			VarInt::writeSignedInt($out, $this->xOffset);
			VarInt::writeSignedInt($out, $this->yOffset);
			Serializer113::writePixels($out, $this->width, $this->height, $this->colors);
		}
	}
}
