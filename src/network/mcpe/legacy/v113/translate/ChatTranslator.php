<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\translate;

use pocketmine\lang\Language;
use pocketmine\network\mcpe\legacy\v113\convert\TextSanitizer113;
use pocketmine\network\mcpe\legacy\v113\protocol\SetTitlePacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\TextPacket113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\protocol\SetTitlePacket;
use pocketmine\network\mcpe\protocol\TextPacket;
use pocketmine\Server;
use function array_map;
use function is_array;
use function is_string;
use function json_decode;

final class ChatTranslator implements Translator{
	public function __construct(private ?Language $language = null){}

	public function register(TranslatorRegistry $registry) : void{
		$registry->downgrade(SetTitlePacket::class, function(SetTitlePacket $packet, Legacy113Session $session) : array{
			$type = match($packet->type){
				SetTitlePacket::TYPE_SET_TITLE_JSON => SetTitlePacket113::TYPE_SET_TITLE,
				SetTitlePacket::TYPE_SET_SUBTITLE_JSON => SetTitlePacket113::TYPE_SET_SUBTITLE,
				SetTitlePacket::TYPE_SET_ACTIONBAR_MESSAGE_JSON => SetTitlePacket113::TYPE_SET_ACTIONBAR_MESSAGE,
				default => $packet->type
			};
			if($type < SetTitlePacket113::TYPE_CLEAR_TITLE || $type > SetTitlePacket113::TYPE_SET_ANIMATION_TIMES){
				return [];
			}
			$text = $type === $packet->type ? $packet->text : ($this->renderComponent(json_decode($packet->text, true, 64)) ?? "");
			return [SetTitlePacket113::create(
				$type, TextSanitizer113::clean($text), $packet->fadeInTime, $packet->stayTime, $packet->fadeOutTime
			)];
		});
		$registry->upgrade(TextPacket113::class, static function(TextPacket113 $packet, Legacy113Session $session) : array{
			if($packet->type !== TextPacket113::TYPE_CHAT){
				return [];
			}
			$result = new TextPacket();
			$result->type = TextPacket::TYPE_CHAT;
			$result->sourceName = $packet->source;
			$result->message = $packet->message;
			return [$result];
		});

		$registry->downgrade(TextPacket::class, function(TextPacket $packet, Legacy113Session $session) : array{
			$type = match($packet->type){
				TextPacket::TYPE_CHAT => TextPacket113::TYPE_CHAT,
				TextPacket::TYPE_POPUP, TextPacket::TYPE_JUKEBOX_POPUP => TextPacket113::TYPE_POPUP,
				TextPacket::TYPE_TIP => TextPacket113::TYPE_TIP,
				TextPacket::TYPE_SYSTEM => TextPacket113::TYPE_SYSTEM,
				TextPacket::TYPE_WHISPER, TextPacket::TYPE_JSON_WHISPER => TextPacket113::TYPE_WHISPER,
				TextPacket::TYPE_ANNOUNCEMENT, TextPacket::TYPE_JSON_ANNOUNCEMENT => TextPacket113::TYPE_ANNOUNCEMENT,
				default => TextPacket113::TYPE_RAW
			};

			$message = match($packet->type){
				TextPacket::TYPE_JSON, TextPacket::TYPE_JSON_WHISPER, TextPacket::TYPE_JSON_ANNOUNCEMENT =>
					$this->renderComponent(json_decode($packet->message, true, 64)) ?? $packet->message,
				default => $packet->needsTranslation || $packet->type === TextPacket::TYPE_TRANSLATION ?
					$this->translate($packet->message, $packet->parameters) : $packet->message
			};

			return [TextPacket113::create(
				$type, TextSanitizer113::clean($packet->sourceName ?? ""), TextSanitizer113::clean($message), []
			)];
		});
	}

	/** @param string[] $parameters */
	private function translate(string $message, array $parameters) : string{
		$language = $this->language ?? Server::getInstance()->getLanguage();
		return $language->translateString($message, array_map($language->translateString(...), $parameters));
	}

	private function renderComponent(mixed $component) : ?string{
		if(is_string($component)){
			return $component;
		}
		if(!is_array($component)){
			return null;
		}
		if(is_string($component["text"] ?? null)){
			return $component["text"];
		}
		if(is_array($component["rawtext"] ?? null)){
			$text = "";
			foreach($component["rawtext"] as $part){
				$text .= $this->renderComponent($part) ?? "";
			}
			return $text;
		}
		if(is_string($component["translate"] ?? null)){
			$with = $component["with"] ?? [];
			$parts = is_array($with) ? ($with["rawtext"] ?? $with) : [];
			$parameters = [];
			if(is_array($parts)){
				foreach($parts as $part){
					$parameters[] = $this->renderComponent($part) ?? "";
				}
			}
			return $this->translate($component["translate"], $parameters);
		}
		return null;
	}
}
