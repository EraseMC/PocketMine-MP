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

use PHPUnit\Framework\TestCase;
use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use pmmp\encoding\VarInt;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\MetadataProperty113;
use pocketmine\network\mcpe\protocol\types\BlockPosition;

final class PacketWireTest extends TestCase{
	public function testReferencePackets() : void{
		$start = StartGamePacket113::create(
			1, 1, 0, new Vector3(0.5, 5.62, 0.5), 0.0, 0.0,
			0, 0, 2, 0, 1, new BlockPosition(0, 4, 0), true, -1,
			false, 0.0, 0.0, true, false, [], "", "Erase", "", false, 0
		);
		foreach([
			["05000474657374", DisconnectPacket113::create(false, "test")],
			["0200000003", PlayStatusPacket113::create(PlayStatusPacket113::PLAYER_SPAWN)],
			["0b0201000000003f0ad7b3400000003f0000000000000000000004000200040001010000000000000000000100000005457261736500000000000000000000", $start]
		] as [$hex, $packet]){
			$out = new ByteBufferWriter();
			$packet->encode($out);
			self::assertSame($hex, bin2hex($out->getData()));
		}
	}

	public function testPool() : void{
		$pool = new PacketPool113();
		for($id = 0; $id <= 255; ++$id){
			$buffer = chr($id);
			$packet = $pool->getPacket($buffer);
			if($id >= 1 && $id <= 93){
				self::assertNotNull($packet);
				self::assertSame($id, $packet->pid());
				self::assertNotSame($packet, $pool->getPacket($buffer));
			}else{
				self::assertNull($packet);
			}
		}
		self::assertNull($pool->getPacket(""));
	}

	public function testMismatchedId() : void{
		$this->expectException(\UnexpectedValueException::class);
		(new PlayStatusPacket113())->decode(new ByteBufferReader("\x05\x00\x00\x00\x03"));
	}

	public function testSerializerWireTypes() : void{
		// UUID halves, a wildcard item with raw NBT and signed-length restriction lists.
		$hex = "7766554433221100ffeeddccbbaa9988" . "0286fcff0702000aff020161020162";
		$data = hex2bin($hex);
		self::assertIsString($data);
		$in = new ByteBufferReader($data);
		$uuid = Serializer113::readUuid($in);
		self::assertSame("00112233-4455-6677-8899-aabbccddeeff", $uuid->toString());
		$item = Serializer113::readItem($in);
		self::assertSame([1, -1, 3, "\x0a\xff", ["a"], ["b"]], [$item->id, $item->meta, $item->count, $item->nbt, $item->canPlaceOn, $item->canDestroy]);
		self::assertSame(0, $in->getUnreadLength());
		$out = new ByteBufferWriter();
		Serializer113::writeUuid($out, $uuid);
		Serializer113::writeItem($out, $item);
		self::assertSame($data, $out->getData());
	}

	public function testMetadata() : void{
		$values = [255, -1234, -123456, 0.125, "text", new ItemStack113(1, 0, 1), new BlockPosition(-3, -300, -71), -9876543210, new Vector3(1.25, 2.5, 3.75)];
		$properties = [];
		foreach($values as $type => $value){
			$properties[120 + $type] = new MetadataProperty113($type, $value);
		}
		$out = new ByteBufferWriter();
		Serializer113::writeMetadata($out, $properties);
		$in = new ByteBufferReader($out->getData());
		self::assertEquals($properties, Serializer113::readMetadata($in));
		self::assertSame(0, $in->getUnreadLength());
	}

	public function testCapturedPackets() : void{
		$directory = getenv("LEGACY113_FIXTURES");
		if($directory === false){
			$directory = dirname(__DIR__, 7) . "/tools/legacy113/fixtures";
		}
		$sessions = glob($directory . "/session-*.jsonl");
		$worlds = glob($directory . "/world-*.jsonl");
		$paths = array_merge($sessions !== false ? $sessions : [], $worlds !== false ? $worlds : []);
		if(count($paths) === 0){
			self::markTestSkipped("Set LEGACY113_FIXTURES to the directory containing session/world JSONL captures");
		}

		$count = 0;
		$pool = new PacketPool113();
		foreach($paths as $path){
			$stream = new \SplFileObject($path);
			foreach($stream as $index => $line){
				if(!is_string($line) || trim($line) === ""){
					continue;
				}
				$row = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
				self::assertIsArray($row);
				if(!in_array($row["kind"] ?? null, ["in-packet", "in"], true)){
					continue;
				}
				self::assertIsString($row["hex"] ?? null);
				$data = hex2bin($row["hex"]);
				self::assertIsString($data);
				if(($row["truncated"] ?? false) === true || (isset($row["length"]) && is_int($row["length"]) && $row["length"] > strlen($data))){
					continue;
				}
				// world.py records at most 400 bytes and omits the original length.
				if($row["kind"] === "in" && strlen($data) === 400 && ord($data[0]) === LoginPacket113::NETWORK_ID){
					$probe = new ByteBufferReader($data);
					$probe->readByteArray(6);
					$length = VarInt::readUnsignedInt($probe);
					if($length > $probe->getUnreadLength()){
						continue;
					}
				}
				$location = basename($path) . " line " . ($index + 1);
				$packet = $pool->getPacket($data);
				self::assertNotNull($packet, $location);
				$in = new ByteBufferReader($data);
				$packet->decode($in);
				self::assertSame(0, $in->getUnreadLength(), $location);
				$out = new ByteBufferWriter();
				$packet->encode($out);
				self::assertSame($data, $out->getData(), $location);
				++$count;
			}
		}
		self::assertGreaterThan(0, $count);
	}
}
