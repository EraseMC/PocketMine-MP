<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __  ____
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

namespace pocketmine\network\mcpe\legacy\v113\inventory;

use pocketmine\network\Network;
use pocketmine\network\NetworkInterface;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;

/** Runs inventory deadlines in idle sessions as well as sessions sending input. */
final class ClassicInventoryTicker implements NetworkInterface{
	/** @var \WeakMap<Network, self>|null */
	private static ?\WeakMap $networks = null;
	/** @var \WeakMap<Legacy113Session, true> */
	private \WeakMap $sessions;

	private function __construct(){
		$this->sessions = new \WeakMap();
	}

	public static function register(Network $network, Legacy113Session $session) : void{
		$networks = self::$networks ??= new \WeakMap();
		$ticker = $networks[$network] ?? null;
		if($ticker === null){
			$ticker = new self();
			if(!$network->registerInterface($ticker)){
				return;
			}
			$networks[$network] = $ticker;
		}
		$ticker->sessions[$session] = true;
	}

	public function start() : void{}

	public function setName(string $name) : void{}

	public function tick() : void{
		foreach($this->sessions as $session => $_){
			if(!$session->getSession()->isConnected()){
				unset($this->sessions[$session]);
			}else{
				$session->getClassicInventory()->tick();
				$session->tickUi();
			}
		}
	}

	public function shutdown() : void{
		$this->sessions = new \WeakMap();
	}
}
