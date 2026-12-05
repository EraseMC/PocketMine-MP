<?php

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\translate;

use PHPUnit\Framework\TestCase;
use pmmp\encoding\ByteBufferReader;
use pocketmine\network\mcpe\legacy\v113\protocol\AvailableCommandsPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\CommandStepPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\SetTitlePacket113;
use pocketmine\network\mcpe\legacy\v113\session\Legacy113Session;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\CommandRequestPacket;
use pocketmine\network\mcpe\protocol\SetTitlePacket;
use pocketmine\network\mcpe\protocol\types\command\CommandOriginData;
use pocketmine\network\mcpe\protocol\types\command\CommandPermissions;
use pocketmine\network\mcpe\protocol\types\command\raw\CommandEnumRawData;
use pocketmine\network\mcpe\protocol\types\command\raw\CommandRawData;
use pocketmine\player\Player;
use Ramsey\Uuid\Uuid;

final class InterfaceTranslatorTest extends TestCase{
	public function testCommandCatalogAndRawArgumentsReachTheNormalCommandHandler() : void{
		$player = $this->createMock(InterfaceTranslatorTestPlayer::class);
		$player->method("isAlive")->willReturn(true);
		$player->method("getUniqueId")->willReturn(Uuid::fromString("00000000-0000-4000-8000-000000000001"));
		$player->method("getId")->willReturn(42);
		$network = $this->createMock(NetworkSession::class);
		$network->method("getPlayer")->willReturn($player);
		$network->method("isConnected")->willReturn(true);
		$network->expects(self::once())->method("handleUpgradedPacket")->with(self::callback(
			static fn(CommandRequestPacket $request) : bool => $request->command === '/msg Alex hello world' &&
				$request->originData->type === CommandOriginData::ORIGIN_PLAYER && $request->originData->playerActorUniqueId === 42
		));
		$session = new Legacy113Session($network);
		$session->markReady();

		$packet = new AvailableCommandsPacket();
		$packet->enumValues = ["msg", "tell"];
		$packet->enums = [new CommandEnumRawData("Aliases", [0, 1])];
		$packet->commandData = [new CommandRawData("msg", "Send a message", 0, CommandPermissions::NORMAL->value, 0, [], [])];
		[$buffer] = $session->encode($packet);
		$legacy = new AvailableCommandsPacket113();
		$legacy->decode(new ByteBufferReader($buffer));
		self::assertJsonStringEqualsJsonString(<<<'JSON'
			{"msg":{"versions":[{"aliases":["tell"],"description":"Send a message","overloads":{"default":{"input":{"parameters":[{"name":"args","type":"rawtext","optional":true}]},"output":{}}},"permission":"any"}]}}
			JSON, $legacy->commandsJson);

		$step = new CommandStepPacket113();
		$step->command = "msg";
		$step->inputJson = '{"args":"Alex hello world"}';
		$session->handleBuffer($session->encodePacket($step));
	}

	public function testJsonActionBarIsRenderedAndSanitized() : void{
		$session = new Legacy113Session($this->createMock(NetworkSession::class));
		$session->markReady();
		$packet = SetTitlePacket::create(SetTitlePacket::TYPE_SET_ACTIONBAR_MESSAGE_JSON, '{"rawtext":[{"text":"Ready\uE010"}]}', 2, 20, 3, "", "", "");
		[$buffer] = $session->encode($packet);
		$legacy = new SetTitlePacket113();
		$legacy->decode(new ByteBufferReader($buffer));
		self::assertSame(SetTitlePacket113::TYPE_SET_ACTIONBAR_MESSAGE, $legacy->type);
		self::assertSame("Ready", $legacy->text);
		self::assertSame([2, 20, 3], [$legacy->fadeIn, $legacy->stay, $legacy->fadeOut]);
	}
}

class InterfaceTranslatorTestPlayer extends Player{
	public function __destruct(){
		// This mock has no live player state to dispose.
	}
}
