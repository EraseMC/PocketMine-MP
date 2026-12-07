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
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;

final class GameRulesChangedPacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x49;

	/** @var array<string, bool|int|float> */
	public array $gameRules = [];

	/**
	 * @param array<string, bool|int|float> $gameRules
	 */
	public static function create(array $gameRules) : self{
		$result = new self();
		$result->gameRules = $gameRules;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->gameRules = Serializer113::readGameRules($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeGameRules($out, $this->gameRules);
	}
}
