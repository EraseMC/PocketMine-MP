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
use pocketmine\network\FilterNoisyPacketException;
use pocketmine\network\mcpe\legacy\v113\protocol\InteractPacket113;
use pocketmine\network\mcpe\NetworkSession;

final class NoisyInputTest extends TestCase{

	private static function interact(int $action, int $target) : InteractPacket113{
		$packet = new InteractPacket113();
		$packet->action = $action;
		$packet->target = $target;
		return $packet;
	}

	public function testHoverIsFilteredAsNoise() : void{
		// Captured from the Windows 10 1.1.5 client: ~840 of these per second while looking around.
		$session = new Legacy113Session($this->createMock(NetworkSession::class));
		$this->expectException(FilterNoisyPacketException::class);
		$session->handleBuffer($session->encodePacket(self::interact(InteractPacket113::ACTION_MOUSEOVER, 0)));
	}

	public function testClicksAreNotFiltered() : void{
		$session = new Legacy113Session($this->createMock(NetworkSession::class));
		// No player is attached, so the click translates to nothing, but it must not be treated as noise.
		$session->handleBuffer($session->encodePacket(self::interact(InteractPacket113::ACTION_LEFT_CLICK, 5)));
		$this->addToAssertionCount(1);
	}
}
