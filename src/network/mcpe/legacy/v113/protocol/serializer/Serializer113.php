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

namespace pocketmine\network\mcpe\legacy\v113\protocol\serializer;

use Ramsey\Uuid\UuidInterface;
use pmmp\encoding\Byte;
use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use pmmp\encoding\LE;
use pmmp\encoding\VarInt;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\legacy\v113\protocol\types\Attribute113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\Decoration113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\EntityAttribute113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\EntityLink113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\MetadataProperty113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\PackInfo113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\PackRef113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\PlayerListEntry113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\Recipe113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\Skin113;
use pocketmine\network\mcpe\protocol\serializer\CommonTypes;
use pocketmine\network\mcpe\protocol\types\BlockPosition;
use pocketmine\utils\Utils;

final class Serializer113{
	private function __construct(){}

	public static function readString(ByteBufferReader $in) : string{
		return CommonTypes::getString($in);
	}

	public static function writeString(ByteBufferWriter $out, string $value) : void{
		CommonTypes::putString($out, $value);
	}

	public static function readBool(ByteBufferReader $in) : bool{
		return CommonTypes::getBool($in);
	}

	public static function writeBool(ByteBufferWriter $out, bool $value) : void{
		CommonTypes::putBool($out, $value);
	}

	public static function readUuid(ByteBufferReader $in) : UuidInterface{
		return CommonTypes::getUUID($in);
	}

	public static function writeUuid(ByteBufferWriter $out, UuidInterface $value) : void{
		CommonTypes::putUUID($out, $value);
	}

	public static function readVector3f(ByteBufferReader $in) : Vector3{
		return CommonTypes::getVector3($in);
	}

	public static function writeVector3f(ByteBufferWriter $out, Vector3 $value) : void{
		CommonTypes::putVector3($out, $value);
	}

	public static function readBlockPosition(ByteBufferReader $in) : BlockPosition{
		return CommonTypes::getBlockPosition($in, false);
	}

	public static function writeBlockPosition(ByteBufferWriter $out, BlockPosition $value) : void{
		CommonTypes::putBlockPosition($out, $value, false);
	}

	public static function readSignedPosition(ByteBufferReader $in) : BlockPosition{
		return CommonTypes::getBlockPosition($in, true);
	}

	public static function writeSignedPosition(ByteBufferWriter $out, BlockPosition $value) : void{
		CommonTypes::putBlockPosition($out, $value, true);
	}

	public static function readLongString(ByteBufferReader $in) : string{
		return $in->readByteArray(LE::readUnsignedInt($in));
	}

	public static function writeLongString(ByteBufferWriter $out, string $value) : void{
		LE::writeUnsignedInt($out, strlen($value));
		$out->writeByteArray($value);
	}

	public static function readByteAngle(ByteBufferReader $in) : float{
		return Byte::readUnsigned($in) * (360 / 256);
	}

	public static function writeByteAngle(ByteBufferWriter $out, float $value) : void{
		Byte::writeUnsigned($out, ((int) ($value * (256 / 360))) & 0xff);
	}

	public static function readUniqueId(ByteBufferReader $in) : int{
		return VarInt::readSignedLong($in);
	}

	public static function writeUniqueId(ByteBufferWriter $out, int $value) : void{
		VarInt::writeSignedLong($out, $value);
	}

	public static function readRuntimeId(ByteBufferReader $in) : int{
		return VarInt::readUnsignedLong($in);
	}

	public static function writeRuntimeId(ByteBufferWriter $out, int $value) : void{
		VarInt::writeUnsignedLong($out, $value);
	}

	public static function readPackInfo(ByteBufferReader $in) : PackInfo113{
		return new PackInfo113(
			self::readString($in),
			self::readString($in),
			LE::readSignedLong($in),
			self::readString($in),
		);
	}

	public static function writePackInfo(ByteBufferWriter $out, PackInfo113 $value) : void{
		self::writeString($out, $value->id);
		self::writeString($out, $value->version);
		LE::writeSignedLong($out, $value->size);
		self::writeString($out, $value->contentKey);
	}

	public static function readPackRef(ByteBufferReader $in) : PackRef113{
		return new PackRef113(
			self::readString($in),
			self::readString($in),
		);
	}

	public static function writePackRef(ByteBufferWriter $out, PackRef113 $value) : void{
		self::writeString($out, $value->id);
		self::writeString($out, $value->version);
	}

	public static function readAttribute(ByteBufferReader $in) : Attribute113{
		return new Attribute113(
			LE::readFloat($in),
			LE::readFloat($in),
			LE::readFloat($in),
			LE::readFloat($in),
			self::readString($in),
		);
	}

	public static function writeAttribute(ByteBufferWriter $out, Attribute113 $value) : void{
		LE::writeFloat($out, $value->min);
		LE::writeFloat($out, $value->max);
		LE::writeFloat($out, $value->current);
		LE::writeFloat($out, $value->default);
		self::writeString($out, $value->name);
	}

	public static function readEntityAttribute(ByteBufferReader $in) : EntityAttribute113{
		return new EntityAttribute113(
			self::readString($in),
			LE::readFloat($in),
			LE::readFloat($in),
			LE::readFloat($in),
		);
	}

	public static function writeEntityAttribute(ByteBufferWriter $out, EntityAttribute113 $value) : void{
		self::writeString($out, $value->name);
		LE::writeFloat($out, $value->min);
		LE::writeFloat($out, $value->current);
		LE::writeFloat($out, $value->max);
	}

	public static function readEntityLink(ByteBufferReader $in) : EntityLink113{
		return new EntityLink113(
			self::readUniqueId($in),
			self::readUniqueId($in),
			Byte::readUnsigned($in),
		);
	}

	public static function writeEntityLink(ByteBufferWriter $out, EntityLink113 $value) : void{
		self::writeUniqueId($out, $value->from);
		self::writeUniqueId($out, $value->to);
		Byte::writeUnsigned($out, $value->type);
	}

	public static function readDecoration(ByteBufferReader $in) : Decoration113{
		return new Decoration113(
			VarInt::readSignedInt($in),
			Byte::readUnsigned($in),
			Byte::readUnsigned($in),
			self::readString($in),
			LE::readUnsignedInt($in),
		);
	}

	public static function writeDecoration(ByteBufferWriter $out, Decoration113 $value) : void{
		VarInt::writeSignedInt($out, $value->iconAndRotation);
		Byte::writeUnsigned($out, $value->xOffset);
		Byte::writeUnsigned($out, $value->yOffset);
		self::writeString($out, $value->label);
		LE::writeUnsignedInt($out, $value->color);
	}

	public static function readSkin(ByteBufferReader $in) : Skin113{
		return new Skin113(
			self::readString($in),
			self::readString($in),
		);
	}

	public static function writeSkin(ByteBufferWriter $out, Skin113 $value) : void{
		self::writeString($out, $value->skinId);
		self::writeString($out, $value->rgba);
	}

	/** @return array<int, MetadataProperty113> */
	public static function readMetadata(ByteBufferReader $in) : array{
		$count = VarInt::readUnsignedInt($in);
		$properties = [];
		for($i = 0; $i < $count; ++$i){
			$key = VarInt::readUnsignedInt($in);
			if(isset($properties[$key])){
				throw new \UnexpectedValueException("Duplicate metadata key $key");
			}
			$type = VarInt::readUnsignedInt($in);
			$value = match($type){
				MetadataProperty113::BYTE => Byte::readUnsigned($in),
				MetadataProperty113::SHORT => LE::readSignedShort($in),
				MetadataProperty113::INT => VarInt::readSignedInt($in),
				MetadataProperty113::FLOAT => LE::readFloat($in),
				MetadataProperty113::STRING => self::readString($in),
				MetadataProperty113::ITEM => self::readItem($in),
				MetadataProperty113::POSITION => self::readSignedPosition($in),
				MetadataProperty113::LONG => self::readUniqueId($in),
				MetadataProperty113::VECTOR3F => self::readVector3f($in),
				default => throw new \UnexpectedValueException("Unknown metadata type $type")
			};
			$properties[$key] = new MetadataProperty113($type, $value);
		}
		return $properties;
	}

	/** @param array<int, MetadataProperty113> $properties */
	public static function writeMetadata(ByteBufferWriter $out, array $properties) : void{
		VarInt::writeUnsignedInt($out, count($properties));
		foreach($properties as $key => $property){
			VarInt::writeUnsignedInt($out, $key);
			VarInt::writeUnsignedInt($out, $property->type);
			$value = $property->value;
			switch($property->type){
				case MetadataProperty113::BYTE:
					if(!is_int($value)){
						break;
					}
					Byte::writeUnsigned($out, $value);
					continue 2;
				case MetadataProperty113::SHORT:
					if(!is_int($value)){
						break;
					}
					LE::writeSignedShort($out, $value);
					continue 2;
				case MetadataProperty113::INT:
					if(!is_int($value)){
						break;
					}
					VarInt::writeSignedInt($out, $value);
					continue 2;
				case MetadataProperty113::FLOAT:
					if(!is_float($value)){
						break;
					}
					LE::writeFloat($out, $value);
					continue 2;
				case MetadataProperty113::STRING:
					if(!is_string($value)){
						break;
					}
					self::writeString($out, $value);
					continue 2;
				case MetadataProperty113::ITEM:
					if(!$value instanceof ItemStack113){
						break;
					}
					self::writeItem($out, $value);
					continue 2;
				case MetadataProperty113::POSITION:
					if(!$value instanceof BlockPosition){
						break;
					}
					self::writeSignedPosition($out, $value);
					continue 2;
				case MetadataProperty113::LONG:
					if(!is_int($value)){
						break;
					}
					self::writeUniqueId($out, $value);
					continue 2;
				case MetadataProperty113::VECTOR3F:
					if(!$value instanceof Vector3){
						break;
					}
					self::writeVector3f($out, $value);
					continue 2;
			}
			throw new \InvalidArgumentException("Invalid value for metadata type $property->type");
		}
	}

	/**
	 * @template T
	 * @param \Closure(ByteBufferReader) : T $read
	 * @return list<T>
	 */
	public static function readList(ByteBufferReader $in, int $count, \Closure $read) : array{
		if($count < 0 || $count > $in->getUnreadLength()){
			throw new \UnexpectedValueException("Invalid list length $count");
		}
		$result = [];
		for($i = 0; $i < $count; ++$i){
			$result[] = $read($in);
		}
		return $result;
	}

	/**
	 * @template T
	 * @param list<T> $values
	 * @param \Closure(ByteBufferWriter, T) : void $write
	 */
	public static function writeList(ByteBufferWriter $out, array $values, \Closure $write) : void{
		VarInt::writeUnsignedInt($out, count($values));
		foreach($values as $value){
			$write($out, $value);
		}
	}

	/**
	 * @template T
	 * @param list<T> $values
	 * @param \Closure(ByteBufferWriter, T) : void $write
	 */
	public static function writeShortList(ByteBufferWriter $out, array $values, \Closure $write) : void{
		if(count($values) > 0xffff){
			throw new \InvalidArgumentException("List exceeds unsigned short length");
		}
		LE::writeUnsignedShort($out, count($values));
		foreach($values as $value){
			$write($out, $value);
		}
	}

	public static function readItem(ByteBufferReader $in) : ItemStack113{
		$id = VarInt::readSignedInt($in);
		if($id <= 0){
			return new ItemStack113($id);
		}
		$aux = VarInt::readSignedInt($in);
		$meta = ($aux >> 8) & 0x7fff;
		$nbt = $in->readByteArray(LE::readUnsignedShort($in));
		$place = self::readList($in, VarInt::readSignedInt($in), self::readString(...));
		$destroy = self::readList($in, VarInt::readSignedInt($in), self::readString(...));
		return ItemStack113::fromWire($id, $meta === 0x7fff ? -1 : $meta, $aux & 0xff, $nbt, $place, $destroy);
	}

	public static function writeItem(ByteBufferWriter $out, ItemStack113 $item) : void{
		VarInt::writeSignedInt($out, $item->id);
		if($item->id <= 0){
			return;
		}
		if(strlen($item->nbt) > 0xffff || $item->count < 0 || $item->count > 255 || $item->meta < -1 || $item->meta >= 0x7fff){
			throw new \InvalidArgumentException("Item exceeds wire field range");
		}
		VarInt::writeSignedInt($out, (($item->meta & 0x7fff) << 8) | $item->count);
		LE::writeUnsignedShort($out, strlen($item->nbt));
		$out->writeByteArray($item->nbt);
		foreach([$item->canPlaceOn, $item->canDestroy] as $restrictions){
			VarInt::writeSignedInt($out, count($restrictions));
			foreach($restrictions as $restriction){
				self::writeString($out, $restriction);
			}
		}
	}

	/** @return array<string, bool|int|float> */
	public static function readGameRules(ByteBufferReader $in) : array{
		$count = VarInt::readUnsignedInt($in);
		$rules = [];
		for($i = 0; $i < $count; ++$i){
			$name = self::readString($in);
			if(isset($rules[$name])){
				throw new \UnexpectedValueException("Duplicate game rule $name");
			}
			$rules[$name] = match(VarInt::readUnsignedInt($in)){
				1 => self::readBool($in),
				2 => VarInt::readUnsignedInt($in),
				3 => LE::readFloat($in),
				default => throw new \UnexpectedValueException("Unknown game rule type")
			};
		}
		return $rules;
	}

	/** @param array<string, bool|int|float> $rules */
	public static function writeGameRules(ByteBufferWriter $out, array $rules) : void{
		VarInt::writeUnsignedInt($out, count($rules));
		foreach(Utils::stringifyKeys($rules) as $name => $value){
			self::writeString($out, $name);
			if(is_bool($value)){
				VarInt::writeUnsignedInt($out, 1);
				self::writeBool($out, $value);
			}elseif(is_int($value)){
				VarInt::writeUnsignedInt($out, 2);
				VarInt::writeUnsignedInt($out, $value);
			}else{
				VarInt::writeUnsignedInt($out, 3);
				LE::writeFloat($out, $value);
			}
		}
	}

	/** @return list<PlayerListEntry113> */
	public static function readPlayerListEntries(ByteBufferReader $in, int $action) : array{
		return self::readList($in, VarInt::readUnsignedInt($in), static function(ByteBufferReader $in) use ($action) : PlayerListEntry113{
			$uuid = self::readUuid($in);
			return match($action){
				0 => new PlayerListEntry113($uuid, self::readUniqueId($in), self::readString($in), self::readSkin($in)),
				1 => new PlayerListEntry113($uuid),
				default => throw new \UnexpectedValueException("Unknown player list action $action")
			};
		});
	}

	/** @param list<PlayerListEntry113> $entries */
	public static function writePlayerListEntries(ByteBufferWriter $out, int $action, array $entries) : void{
		VarInt::writeUnsignedInt($out, count($entries));
		foreach($entries as $entry){
			self::writeUuid($out, $entry->uuid);
			if($action === 0){
				self::writeUniqueId($out, $entry->entityUniqueId);
				self::writeString($out, $entry->name);
				self::writeSkin($out, $entry->skin ?? throw new \InvalidArgumentException("Missing player skin"));
			}elseif($action !== 1){
				throw new \InvalidArgumentException("Unknown player list action $action");
			}
		}
	}

	private static function area(int $width, int $height) : int{
		if($width < 0 || $height < 0){
			throw new \UnexpectedValueException("Negative grid dimensions");
		}
		return $width * $height;
	}

	/** @return list<int> */
	public static function readPixels(ByteBufferReader $in, int $width, int $height) : array{
		return self::readList($in, self::area($width, $height), VarInt::readUnsignedInt(...));
	}

	/** @param list<int> $pixels */
	public static function writePixels(ByteBufferWriter $out, int $width, int $height, array $pixels) : void{
		if(count($pixels) !== self::area($width, $height)){
			throw new \InvalidArgumentException("Pixel count differs from map dimensions");
		}
		foreach($pixels as $pixel){
			VarInt::writeUnsignedInt($out, $pixel);
		}
	}

	public static function readRecipe(ByteBufferReader $in) : Recipe113{
		$type = VarInt::readSignedInt($in);
		switch($type){
			case 0:
			case 1:
			case 5:
				$width = $height = 0;
				if($type === 1){
					$width = VarInt::readSignedInt($in);
					$height = VarInt::readSignedInt($in);
					$count = self::area($width, $height);
				}else{
					$count = VarInt::readUnsignedInt($in);
				}
				$input = self::readList($in, $count, self::readItem(...));
				$output = self::readList($in, VarInt::readUnsignedInt($in), self::readItem(...));
				return new Recipe113($type, $input, $output, self::readUuid($in), $width, $height);
			case 2:
			case 3:
				$id = VarInt::readSignedInt($in);
				$damage = $type === 3 ? VarInt::readSignedInt($in) : 0;
				return new Recipe113($type, output: [self::readItem($in)], inputId: $id, inputDamage: $damage);
			case 4:
				return new Recipe113($type, uuid: self::readUuid($in));
			default:
				throw new \UnexpectedValueException("Unknown recipe type $type");
		}
	}

	public static function writeRecipe(ByteBufferWriter $out, Recipe113 $recipe) : void{
		VarInt::writeSignedInt($out, $recipe->type);
		switch($recipe->type){
			case 0:
			case 1:
			case 5:
				if($recipe->type === 1){
					if(count($recipe->input) !== self::area($recipe->width, $recipe->height)){
						throw new \InvalidArgumentException("Ingredient count differs from recipe dimensions");
					}
					VarInt::writeSignedInt($out, $recipe->width);
					VarInt::writeSignedInt($out, $recipe->height);
					foreach($recipe->input as $item){
						self::writeItem($out, $item);
					}
				}else{
					self::writeList($out, $recipe->input, self::writeItem(...));
				}
				self::writeList($out, $recipe->output, self::writeItem(...));
				self::writeUuid($out, $recipe->uuid ?? throw new \InvalidArgumentException("Missing recipe UUID"));
				break;
			case 2:
			case 3:
				if(count($recipe->output) !== 1){
					throw new \InvalidArgumentException("Expected one furnace result");
				}
				VarInt::writeSignedInt($out, $recipe->inputId);
				if($recipe->type === 3){
					VarInt::writeSignedInt($out, $recipe->inputDamage);
				}
				self::writeItem($out, $recipe->output[0]);
				break;
			case 4:
				self::writeUuid($out, $recipe->uuid ?? throw new \InvalidArgumentException("Missing recipe UUID"));
				break;
			default:
				throw new \InvalidArgumentException("Unknown recipe type $recipe->type");
		}
	}
}
