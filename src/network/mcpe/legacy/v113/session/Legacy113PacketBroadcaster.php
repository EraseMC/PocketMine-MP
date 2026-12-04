<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\session;

use pocketmine\event\server\DataPacketSendEvent;
use pocketmine\network\mcpe\PacketBroadcaster;

/**
 * Translation of a packet may depend on what the recipient has seen so far, so every protocol 113 recipient
 * gets its own translation instead of one shared encoded batch.
 */
final class Legacy113PacketBroadcaster implements PacketBroadcaster{

	public function broadcastPackets(array $recipients, array $packets) : void{
		if(DataPacketSendEvent::hasHandlers()){
			$ev = new DataPacketSendEvent($recipients, $packets);
			$ev->call();
			if($ev->isCancelled()){
				return;
			}
			$packets = $ev->getPackets();
		}

		foreach($recipients as $recipient){
			$legacy = $recipient->getLegacy113();
			if($legacy === null){
				throw new \InvalidArgumentException("Recipient " . $recipient->getDisplayName() . " is not a 1.1 client");
			}
			foreach($packets as $packet){
				foreach($legacy->encode($packet) as $buffer){
					$recipient->addToSendBuffer($buffer);
				}
			}
		}
	}
}
