<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\session;

use function bin2hex;
use function fclose;
use function fopen;
use function fwrite;
use function getenv;
use function is_dir;
use function json_encode;
use function microtime;
use function ord;
use function preg_replace;
use function round;
use function strlen;
use const JSON_THROW_ON_ERROR;

/**
 * Debug aid for test servers: when the LEGACY113_CAPTURE environment variable names a directory, every protocol 113
 * packet of a session is written there as JSON lines ({"id", "hex", "kind": "in"|"out", "t"}), the same format as the
 * fixtures in tools/legacy113. Chunk data is recorded by length only.
 */
final class PacketCapture113{
	private const FULL_CHUNK_DATA = 0x3a;

	/** @var resource */
	private $file;

	private function __construct(string $path){
		$file = fopen($path, "ab");
		if($file === false){
			throw new \RuntimeException("Cannot open $path");
		}
		$this->file = $file;
	}

	public static function open(string $sessionName) : ?self{
		$dir = getenv("LEGACY113_CAPTURE");
		if($dir === false || $dir === "" || !is_dir($dir)){
			return null;
		}
		$name = preg_replace('/[^A-Za-z0-9_.-]/', "_", $sessionName) ?? "session";
		return new self($dir . "/capture-" . (int) round(microtime(true) * 1000) . "-" . $name . ".jsonl");
	}

	public function record(string $kind, string $buffer) : void{
		if($buffer === ""){
			return;
		}
		$id = ord($buffer[0]);
		$entry = ["id" => $id, "kind" => $kind, "t" => round(microtime(true) * 1000)];
		if($kind === "out" && $id === self::FULL_CHUNK_DATA){
			$entry["length"] = strlen($buffer);
		}else{
			$entry["hex"] = bin2hex($buffer);
		}
		fwrite($this->file, json_encode($entry, JSON_THROW_ON_ERROR) . "\n");
	}

	public function close() : void{
		fclose($this->file);
	}
}
