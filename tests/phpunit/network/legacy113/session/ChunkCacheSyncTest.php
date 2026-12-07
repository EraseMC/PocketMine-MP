<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\session;

use PHPUnit\Framework\TestCase;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\cache\ChunkCache;
use pocketmine\network\mcpe\legacy\v113\Legacy113;
use pocketmine\network\mcpe\legacy\v113\Legacy113Compressor;
use pocketmine\world\format\Chunk;
use pocketmine\world\World;
use pocketmine\world\WorldTimings;
use function spl_object_id;

final class ChunkCacheSyncTest extends TestCase{
	private World $world;
	private ?Chunk $chunk;
	private int $listeners = 0;
	private int $builds = 0;

	protected function setUp() : void{
		$this->chunk = new Chunk([], false);
		$world = $this->createMock(World::class);
		$world->method("getFolderName")->willReturn("chunk-cache-sync-test");
		$world->method("getChunk")->willReturnCallback(fn() => $this->chunk);
		$world->method("registerChunkListener")->willReturnCallback(function() : void{ ++$this->listeners; });
		$world->timings = new WorldTimings($world);
		$this->world = $world;
	}

	protected function tearDown() : void{
		// Caches are kept per world object id; drop this one so a later mock with a reused id starts empty.
		$instances = new \ReflectionProperty(ChunkCache::class, "instances");
		$all = $instances->getValue();
		self::assertIsArray($all);
		unset($all[spl_object_id($this->world)]);
		$instances->setValue(null, $all);
	}

	private function request(int $chunkX = 3, int $chunkZ = -2) : ?string{
		return ChunkCache::getInstance($this->world, Legacy113Compressor::getInstance())->requestSync(
			$chunkX, $chunkZ, Legacy113::PROTOCOL, function(Chunk $chunk) use ($chunkX, $chunkZ) : string{
				++$this->builds;
				return "chunk $chunkX $chunkZ #$this->builds";
			}
		);
	}

	public function testSecondRequestIsServedFromCache() : void{
		self::assertSame("chunk 3 -2 #1", $this->request());
		self::assertSame("chunk 3 -2 #1", $this->request());
		self::assertSame(1, $this->builds);
		// The cache listens to the chunk, so an edit can drop the entry.
		self::assertSame(1, $this->listeners);
	}

	public function testBlockChangeRebuildsTheChunk() : void{
		$this->request();
		ChunkCache::getInstance($this->world, Legacy113Compressor::getInstance())->onBlockChanged(new Vector3(3 * 16 + 5, 70, -2 * 16 + 1));
		self::assertSame("chunk 3 -2 #2", $this->request());
	}

	public function testUnloadedChunkIsNotCached() : void{
		$this->chunk = null;
		self::assertNull($this->request());
		$this->chunk = new Chunk([], false);
		self::assertSame("chunk 3 -2 #1", $this->request());
	}

	public function testOtherChunksAndProtocolsKeepTheirOwnEntries() : void{
		$this->request(0, 0);
		self::assertSame("chunk 1 0 #2", $this->request(1, 0));
		self::assertSame("chunk 0 0 #1", $this->request(0, 0));
	}
}
