<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113;

use pocketmine\network\mcpe\compression\Compressor;
use pocketmine\network\mcpe\compression\DecompressionException;
use pocketmine\network\mcpe\protocol\types\CompressionAlgorithm;
use pocketmine\utils\SingletonTrait;
use pocketmine\utils\Utils;
use function zlib_decode;
use function zlib_encode;
use const ZLIB_ENCODING_DEFLATE;

/**
 * Protocol 113 batches are zlib streams with the RFC 1950 header and Adler-32 trailer, always compressed.
 */
final class Legacy113Compressor implements Compressor{
	use SingletonTrait;

	public const LEVEL = 7;
	public const MAX_DECOMPRESSION_SIZE = 2 * 1024 * 1024;

	private static function make() : self{
		return new self();
	}

	public function decompress(string $payload) : string{
		$result = @zlib_decode($payload, self::MAX_DECOMPRESSION_SIZE);
		if($result === false){
			throw new DecompressionException("Failed to decompress protocol 113 batch");
		}
		return $result;
	}

	public function compress(string $payload) : string{
		return Utils::assumeNotFalse(zlib_encode($payload, ZLIB_ENCODING_DEFLATE, self::LEVEL), "ZLIB compression failed");
	}

	public function getNetworkType() : CompressionAlgorithm{
		return CompressionAlgorithm::ZLIB;
	}

	public function getCompressionThreshold() : ?int{
		return 0;
	}
}
