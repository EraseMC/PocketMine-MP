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

namespace pocketmine\network\mcpe\legacy\v113\serializer;

use PHPUnit\Framework\TestCase;
use pmmp\encoding\ByteBufferWriter;
use pocketmine\block\tile\Barrel;
use pocketmine\block\tile\Chest;
use pocketmine\block\tile\Sign;
use pocketmine\block\utils\SignText;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\legacy\v113\protocol\FullChunkDataPacket113;
use pocketmine\network\mcpe\protocol\serializer\NetworkNbtSerializer;
use pocketmine\world\format\Chunk;
use pocketmine\world\format\LightArray;
use pocketmine\world\format\PalettedBlockArray;
use pocketmine\world\format\SubChunk;
use pocketmine\world\World;
use function array_fill;
use function bin2hex;
use function hash;
use function ord;
use function pack;
use function str_repeat;
use function substr;

final class Chunk113SerializerTest extends TestCase{
	public function testSparseChunkWithLightAndBiomeAtSurface() : void{
		$chunk = new Chunk([], true);
		$chunk->setBlockStateId(2, 2, 7, VanillaBlocks::GRANITE()->getStateId());
		$chunk->setBlockStateId(2, 3, 7, VanillaBlocks::SPRUCE_PLANKS()->getStateId());
		$chunk->setBlockStateId(1, 32, 3, VanillaBlocks::GLASS()->getStateId());
		$chunk->setBlockStateId(1, 240, 1, VanillaBlocks::STONE()->getStateId());
		$chunk->setBlockStateId(1, 240, 1, VanillaBlocks::AIR()->getStateId());
		$chunk->setBlockStateId(0, -1, 0, VanillaBlocks::STONE()->getStateId());
		$chunk->setBlockStateId(0, 256, 0, VanillaBlocks::STONE()->getStateId());
		$chunk->setHeightMapArray(array_fill(0, 256, 0));
		$chunk->setHeightMap(2, 7, 4);
		$chunk->setHeightMap(1, 3, 33);
		$chunk->setHeightMap(0, 0, 257);
		$chunk->setBiomeId(2, 3, 7, 191);
		$chunk->setBiomeId(2, 4, 7, 4);
		$chunk->setBiomeId(1, 32, 3, 2);
		$chunk->setLightPopulated();
		$section = $chunk->getSubChunk(0);
		$section->getBlockSkyLightArray()->set(2, 2, 7, 2);
		$section->getBlockSkyLightArray()->set(2, 3, 7, 13);
		$section->getBlockLightArray()->set(2, 2, 7, 9);
		$section->getBlockLightArray()->set(2, 3, 7, 4);
		$chunk->getSubChunk(1)->setBlockSkyLightArray(LightArray::fill(15));

		$zero = str_repeat("\x00", 2048);
		$ids = str_repeat("\x00", 4096);
		$ids[626] = "\x01";
		$ids[627] = "\x05";
		$meta = $sky = $light = $zero;
		$meta[313] = "\x11";
		$sky[313] = "\xd2";
		$light[313] = "\x49";
		$expected = "\x03\x00" . $ids . $meta . $sky . $light;
		$expected .= "\x00" . str_repeat("\x00", 6144) . str_repeat("\xff", 2048) . $zero;

		$ids = str_repeat("\x00", 4096);
		$ids[304] = "\x14";
		$expected .= "\x00" . $ids . $zero . $zero . $zero;
		$heights = array_fill(0, 256, 0);
		$heights[114] = 4;
		$heights[49] = 33;
		$biomes = str_repeat("\x00", 256);
		$biomes[114] = "\x06";
		$biomes[49] = "\x02";
		$expected .= pack("v*", ...$heights) . $biomes . "\x00\x00";

		self::assertSame($expected, (new Chunk113Serializer())->serialize($chunk, -2, 3));
	}

	public function testFlatChunkMatchesTheClientFixture() : void{
		$chunk = new Chunk([], true);
		$chunk->getSubChunk(0)->setBlockSkyLightArray(LightArray::fill(15));
		$chunk->setHeightMapArray(array_fill(0, 256, 4));
		$chunk->setLightPopulated();
		$bedrock = VanillaBlocks::BEDROCK()->getStateId();
		$dirt = VanillaBlocks::DIRT()->getStateId();
		$grass = VanillaBlocks::GRASS()->getStateId();
		for($x = 0; $x < 16; ++$x){
			for($z = 0; $z < 16; ++$z){
				$chunk->setBlockStateId($x, 0, $z, $bedrock);
				$chunk->setBlockStateId($x, 1, $z, $dirt);
				$chunk->setBlockStateId($x, 2, $z, $dirt);
				$chunk->setBlockStateId($x, 3, $z, $grass);
				$chunk->setBiomeId($x, 3, $z, 1);
			}
		}
		$data = (new Chunk113Serializer())->serialize($chunk, -2, 3);
		$expected = "\x01\x00" . str_repeat("\x07\x03\x03\x02" . str_repeat("\x00", 12), 256)
			. str_repeat("\x00", 2048) . str_repeat("\xff", 2048) . str_repeat("\x00", 2048)
			. str_repeat("\x04\x00", 256) . str_repeat("\x01", 256) . "\x00\x00";
		self::assertSame($expected, $data);
		// SHA-256 of world.py::flat_chunk().
		self::assertSame("67099185a85dbe34601e40a92508b5c457c6172fb31ce087e4bf5107f772de50", hash("sha256", $data));

		$writer = new ByteBufferWriter();
		FullChunkDataPacket113::create(-2, 3, $data)->encode($writer);
		self::assertSame("\x3a\x03\x06\x84\x56" . $data, $writer->getData());
	}

	public function testUnpopulatedSkyAndEmptyChunk() : void{
		$chunk = new Chunk([], true);
		$serializer = new Chunk113Serializer();
		self::assertSame(str_repeat("\x00", 771), $serializer->serialize($chunk, 0, 0));
		$chunk->setBlockStateId(2, 2, 7, VanillaBlocks::STONE()->getStateId());
		$chunk->setBlockStateId(4, 255, 4, VanillaBlocks::STONE()->getStateId());
		$data = $serializer->serialize($chunk, 0, 0);

		self::assertSame(16, ord($data[0]));
		self::assertSame("00f0ffffffffffff", bin2hex(substr($data, 1 + 6145 + 312, 8)));
		self::assertSame(str_repeat("\xff", 8), substr($data, 1 + 6145, 8));
		self::assertSame("\x00\x01", substr($data, 1 + 16 * 10241 + 2 * 68, 2));
	}

	public function testTileNbtUses113Fields() : void{
		$chunk = new Chunk([], true);
		$world = $this->createMock(World::class);
		$world->method("isLoaded")->willReturn(true);
		$sign = new Sign($world, new Vector3(-29, 4, 52));
		$sign->setText(new SignText(["One", "Two", "", "Four"]));
		$chest = new Chest($world, new Vector3(-17, 4, 53));
		$chest->readSaveData(CompoundTag::create()->setInt("pairx", -16)->setInt("pairz", 53)->setString("CustomName", "Tools"));
		$barrel = new Barrel($world, new Vector3(-29, 4, 54));
		$outside = new Sign($world, new Vector3(-29, 256, 52));
		foreach([$sign, $chest, $barrel, $outside] as $tile){
			$chunk->addTile($tile);
		}
		$chunk->setBlockStateId(3, 4, 4, VanillaBlocks::OAK_SIGN()->getStateId());
		$chunk->setBlockStateId(15, 4, 5, VanillaBlocks::CHEST()->getStateId());
		$chunk->setBlockStateId(3, 4, 6, VanillaBlocks::BARREL()->getStateId());

		$data = (new Chunk113Serializer())->serialize($chunk, -2, 3);
		$roots = (new NetworkNbtSerializer())->readMultiple(substr($data, 11012));
		self::assertCount(2, $roots);
		$signTag = $roots[0]->mustGetCompoundTag();
		self::assertTrue(CompoundTag::create()->setString("id", "Sign")->setInt("x", -29)->setInt("y", 4)->setInt("z", 52)
			->setString("Text1", "One")->setString("Text2", "Two")->setString("Text3", "")->setString("Text4", "Four")->equals($signTag));
		$chestTag = $roots[1]->mustGetCompoundTag();
		self::assertTrue(CompoundTag::create()->setString("id", "Chest")->setInt("x", -17)->setInt("y", 4)->setInt("z", 53)
			->setInt("pairx", -16)->setInt("pairz", 53)->setString("CustomName", "Tools")->equals($chestTag));
	}

	public function testSecondaryLayerFillsOnlyAir() : void{
		$air = VanillaBlocks::AIR()->getStateId();
		$primary = new PalettedBlockArray($air);
		$secondary = new PalettedBlockArray($air);
		$primary->set(2, 2, 7, VanillaBlocks::GLASS()->getStateId());
		$water = VanillaBlocks::WATER()->setStill()->getStateId();
		$secondary->set(2, 2, 7, $water);
		$secondary->set(2, 3, 7, $water);
		$chunk = new Chunk([0 => new SubChunk($air, [$primary, $secondary], new PalettedBlockArray(1))], true);

		$data = (new Chunk113Serializer())->serialize($chunk, 0, 0);
		self::assertSame("\x14\x09", substr($data, 2 + 626, 2));
	}
}
