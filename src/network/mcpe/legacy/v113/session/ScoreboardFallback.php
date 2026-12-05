<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\session;

use pocketmine\network\mcpe\legacy\v113\convert\TextSanitizer113;
use pocketmine\network\mcpe\legacy\v113\protocol\TextPacket113;
use pocketmine\network\mcpe\protocol\RemoveObjectivePacket;
use pocketmine\network\mcpe\protocol\SetDisplayObjectivePacket;
use pocketmine\network\mcpe\protocol\SetScorePacket;
use pocketmine\network\mcpe\protocol\SetScoreboardIdentityPacket;
use pocketmine\network\mcpe\protocol\types\ScorePacketEntry;
use pocketmine\network\mcpe\protocol\types\ScorePacketEntryAction;
use pocketmine\utils\Utils;
use function array_slice;
use function explode;
use function hrtime;
use function implode;
use function intdiv;
use function max;
use function mb_str_split;
use function str_contains;
use function str_repeat;
use function strtolower;
use function usort;

final class ScoreboardFallback{
	private ?SetDisplayObjectivePacket $sidebar = null;
	/** @var array<string, array<int, ScorePacketEntry>> */
	private array $scores = [];
	/** @var array<int, int> */
	private array $identities = [];
	private int $nextRefresh = 0;
	private bool $visible = false;

	public function display(SetDisplayObjectivePacket $packet) : void{
		if($packet->displaySlot === SetDisplayObjectivePacket::DISPLAY_SLOT_SIDEBAR){
			$this->sidebar = $packet->objectiveName !== "" ? clone $packet : null;
			$this->nextRefresh = 0;
		}
	}

	public function update(SetScorePacket $packet) : void{
		foreach($packet->getEntries() as $entry){
			if($entry->action === ScorePacketEntryAction::REMOVE){
				if($entry->objectiveName !== null){
					unset($this->scores[$entry->objectiveName][$entry->scoreboardId]);
				}else{
					foreach(Utils::stringifyKeys($this->scores) as $objective => $_){
						unset($this->scores[$objective][$entry->scoreboardId]);
					}
				}
			}elseif($entry->objectiveName !== null){
				$this->scores[$entry->objectiveName][$entry->scoreboardId] = clone $entry;
			}
		}
	}

	public function identities(SetScoreboardIdentityPacket $packet) : void{
		foreach($packet->entries as $entry){
			if($packet->type === SetScoreboardIdentityPacket::TYPE_REGISTER_IDENTITY && $entry->actorUniqueId !== null){
				$this->identities[$entry->scoreboardId] = $entry->actorUniqueId;
			}else{
				unset($this->identities[$entry->scoreboardId]);
			}
		}
	}

	public function remove(RemoveObjectivePacket $packet) : void{
		unset($this->scores[$packet->objectiveName]);
		if($this->sidebar?->objectiveName === $packet->objectiveName){
			$this->sidebar = null;
			$this->nextRefresh = 0;
		}
	}

	public function tick(Legacy113Session $session) : void{
		$now = (int) hrtime(true);
		if(!$session->isReady() || $now < $this->nextRefresh){
			return;
		}
		$this->nextRefresh = $now + 1_000_000_000;
		if($this->sidebar === null){
			if($this->visible){
				$session->sendPacket113(TextPacket113::create(TextPacket113::TYPE_TIP, "", " ", []));
				$this->visible = false;
			}
			return;
		}

		$ascending = $this->sidebar->sortOrder === SetDisplayObjectivePacket::SORT_ORDER_ASCENDING;
		$entries = $this->scores[$this->sidebar->objectiveName] ?? [];
		usort($entries, static fn(ScorePacketEntry $a, ScorePacketEntry $b) : int => $ascending ? $a->score <=> $b->score : $b->score <=> $a->score);
		$world = $session->getSession()->getPlayer()?->getWorld();
		$lines = [self::line($this->sidebar->displayName)];
		foreach(array_slice($entries, 0, 15) as $entry){
			$name = $entry->customName;
			$actor = $this->identities[$entry->scoreboardId] ?? $entry->actorUniqueId;
			if($name === null && $actor !== null){
				$name = $world?->getEntity($actor)?->getNameTag();
			}
			$lines[] = self::line($name ?? "");
		}
		$widths = [];
		foreach($lines as $line){
			$widths[] = self::width($line);
		}
		$width = max($widths);
		foreach($lines as $i => $line){
			$lines[$i] = str_repeat(" ", 110) . $line . "§r" . str_repeat(" ", intdiv($width - $widths[$i], 4));
		}
		$session->sendPacket113(TextPacket113::create(TextPacket113::TYPE_TIP, "", implode("\n", $lines), []));
		$this->visible = true;
	}

	private static function line(string $text) : string{
		return explode("\n", TextSanitizer113::clean($text), 2)[0];
	}

	private static function width(string $line) : int{
		$width = 0;
		$bold = $format = false;
		foreach(mb_str_split($line) as $char){
			if($format){
				$code = strtolower($char);
				$bold = $code === "l" || ($bold && !str_contains("0123456789abcdefr", $code));
				$format = false;
				continue;
			}
			if($char === "§"){
				$format = true;
				continue;
			}
			$width += match(true){
				str_contains("!.,:;|i'", $char) => 2,
				str_contains("l`", $char) => 3,
				str_contains(' It[]"()*{}', $char) => 4,
				str_contains("fk<>", $char) => 5,
				str_contains("@~", $char) => 7,
				default => 6
			} + (int) $bold;
		}
		return $width;
	}
}
