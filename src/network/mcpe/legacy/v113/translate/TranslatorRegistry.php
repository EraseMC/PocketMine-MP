<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\translate;

use pocketmine\network\mcpe\legacy\v113\protocol\Packet113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\protocol\ClientboundPacket;
use pocketmine\network\mcpe\protocol\ServerboundPacket;

/**
 * Every protocol 113 packet the client may send has an upgrader or an explicit reason to be ignored, and every
 * current clientbound packet has a downgrader or an explicit reason to be dropped. Nothing is lost silently.
 */
final class TranslatorRegistry{
	/** @phpstan-var array<class-string<Packet113>, \Closure(Packet113, Legacy113Session) : list<ServerboundPacket>> */
	private array $upgraders = [];
	/** @phpstan-var array<class-string<Packet113>, string> */
	private array $ignored = [];
	/** @phpstan-var array<class-string<ClientboundPacket>, \Closure(ClientboundPacket, Legacy113Session) : list<Packet113>> */
	private array $downgraders = [];
	/** @phpstan-var array<class-string<ClientboundPacket>, string> */
	private array $dropped = [];

	/**
	 * @param Translator[] $translators
	 */
	public function __construct(array $translators){
		foreach($translators as $translator){
			$translator->register($this);
		}
	}

	private static ?self $default = null;

	public static function default() : self{
		return self::$default ??= new self(Translators::all());
	}

	/**
	 * @template TPacket of Packet113
	 * @phpstan-param class-string<TPacket> $class
	 * @phpstan-param \Closure(TPacket, Legacy113Session) : list<ServerboundPacket> $upgrader
	 */
	public function upgrade(string $class, \Closure $upgrader) : void{
		$this->assertFree($class);
		/** @phpstan-var \Closure(Packet113, Legacy113Session) : list<ServerboundPacket> $upgrader */
		$this->upgraders[$class] = $upgrader;
	}

	/**
	 * @phpstan-param class-string<Packet113> $class
	 */
	public function ignore(string $class, string $reason) : void{
		$this->assertFree($class);
		$this->ignored[$class] = $reason;
	}

	/**
	 * @template TPacket of ClientboundPacket
	 * @phpstan-param class-string<TPacket> $class
	 * @phpstan-param \Closure(TPacket, Legacy113Session) : list<Packet113> $downgrader
	 */
	public function downgrade(string $class, \Closure $downgrader) : void{
		$this->assertFree($class);
		/** @phpstan-var \Closure(ClientboundPacket, Legacy113Session) : list<Packet113> $downgrader */
		$this->downgraders[$class] = $downgrader;
	}

	/**
	 * @phpstan-param class-string<ClientboundPacket> $class
	 */
	public function drop(string $class, string $reason) : void{
		$this->assertFree($class);
		$this->dropped[$class] = $reason;
	}

	private function assertFree(string $class) : void{
		if(isset($this->upgraders[$class]) || isset($this->ignored[$class]) || isset($this->downgraders[$class]) || isset($this->dropped[$class])){
			throw new \LogicException("$class is already registered");
		}
	}

	/**
	 * @phpstan-param class-string<Packet113> $class
	 * @phpstan-return (\Closure(Packet113, Legacy113Session) : list<ServerboundPacket>)|null
	 */
	public function getUpgrader(string $class) : ?\Closure{
		return $this->upgraders[$class] ?? null;
	}

	/**
	 * @phpstan-param class-string<ClientboundPacket> $class
	 * @phpstan-return (\Closure(ClientboundPacket, Legacy113Session) : list<Packet113>)|null
	 */
	public function getDowngrader(string $class) : ?\Closure{
		return $this->downgraders[$class] ?? null;
	}

	public function isIgnored(string $class) : bool{
		return isset($this->ignored[$class]);
	}

	public function isDropped(string $class) : bool{
		return isset($this->dropped[$class]);
	}

	/** @phpstan-return array<class-string<Packet113>, string> */
	public function getIgnored() : array{ return $this->ignored; }

	/** @phpstan-return array<class-string<ClientboundPacket>, string> */
	public function getDropped() : array{ return $this->dropped; }

	/** @phpstan-return list<class-string<Packet113>> */
	public function getUpgradable() : array{ return array_keys($this->upgraders); }

	/** @phpstan-return list<class-string<ClientboundPacket>> */
	public function getDowngradable() : array{ return array_keys($this->downgraders); }
}
