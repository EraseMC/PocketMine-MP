<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\translate;

use pmmp\encoding\ByteBufferReader;
use PHPUnit\Framework\TestCase;
use pocketmine\lang\Language;
use pocketmine\network\mcpe\legacy\v113\protocol\TextPacket113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\TextPacket;
use function dirname;

final class ChatTranslatorTest extends TestCase{
	public function testChatUpgradesAndOtherClientTextIsIgnored() : void{
		$network = $this->createMock(NetworkSession::class);
		$network->method("isConnected")->willReturn(true);
		$network->expects(self::once())->method("handleUpgradedPacket")->with(self::callback(static function(TextPacket $packet) : bool{
			return $packet->type === TextPacket::TYPE_CHAT && $packet->message === "Привет!";
		}));
		$session = new Legacy113Session($network);
		$session->handleBuffer($session->encodePacket(TextPacket113::create(TextPacket113::TYPE_SYSTEM, "", "ignored", [])));
		$session->handleBuffer($session->encodePacket(TextPacket113::create(TextPacket113::TYPE_CHAT, "Client name", "Привет!", [])));
	}

	public function testTranslationsUseServerLanguageBeforeFormattingFor113() : void{
		$language = new Language("eng", dirname(__DIR__, 5) . "/resources/translations");
		$registry = new TranslatorRegistry([new ChatTranslator($language)]);
		$session = new Legacy113Session($this->createMock(NetworkSession::class), $registry);
		$session->markReady();

		$modern = TextPacket::translation("§g%multiplayer.player.joined", ["Alex\u{E010}\u{1F600}"]);
		[$buffer] = $session->encode($modern);
		$result = new TextPacket113();
		$result->decode(new ByteBufferReader($buffer));
		self::assertSame(TextPacket113::TYPE_RAW, $result->type);
		self::assertSame("§6Alex joined the game", $result->message);
		self::assertSame([], $result->parameters);

		[$buffer] = $session->encode(TextPacket::jukeboxPopup("record.nowPlaying", ["music"]));
		$result->decode(new ByteBufferReader($buffer));
		self::assertSame(TextPacket113::TYPE_POPUP, $result->type);
		self::assertSame("Now playing: music", $result->message);
	}

	public function testRawtextObjectWhisperKeepsItsMessage() : void{
		$session = new Legacy113Session($this->createMock(NetworkSession::class));
		$session->markReady();
		$packet = new TextPacket();
		$packet->type = TextPacket::TYPE_JSON_WHISPER;
		$packet->message = '{"rawtext":[{"text":"First "},{"text":"second"}]}';
		[$buffer] = $session->encode($packet);
		$result = new TextPacket113();
		$result->decode(new ByteBufferReader($buffer));
		self::assertSame(TextPacket113::TYPE_WHISPER, $result->type);
		self::assertSame("First second", $result->message);
	}
}
