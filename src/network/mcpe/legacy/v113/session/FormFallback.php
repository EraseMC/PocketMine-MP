<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\session;

use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\TreeRoot;
use pocketmine\network\mcpe\handler\InGamePacketHandler;
use pocketmine\network\mcpe\legacy\v113\convert\ItemMap113;
use pocketmine\network\mcpe\legacy\v113\convert\TextSanitizer113;
use pocketmine\network\mcpe\legacy\v113\protocol\BlockEntityDataPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerClosePacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerOpenPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetContentPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetSlotPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\CraftingEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\DropItemPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MobEquipmentPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\Packet113;
use pocketmine\network\mcpe\legacy\v113\protocol\TextPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use pocketmine\network\mcpe\legacy\v113\protocol\UpdateBlockPacket113;
use pocketmine\network\mcpe\protocol\ModalFormRequestPacket;
use pocketmine\network\mcpe\protocol\serializer\NetworkNbtSerializer;
use pocketmine\network\mcpe\protocol\types\BlockPosition;
use pocketmine\player\Player;
use pocketmine\world\World;
use function array_fill;
use function array_shift;
use function array_values;
use function explode;
use function hrtime;
use function is_array;
use function json_decode;
use function mb_substr;
use function min;

final class FormFallback{
	// The modern InventoryManager generates IDs 1–99. Reserve the last dynamic ID for this client-only chest.
	private const WINDOW = ContainerSetContentPacket113::WINDOW_LAST;
	/** @var list<FormMenu113> */
	private array $queue = [];
	private ?FormMenu113 $active = null;
	private ?Vector3 $chest = null;
	private ?World $world = null;
	private bool $redraw = false;
	private bool $showPrompt = false;
	private bool $chestSent = false;
	private int $closeDeadline = 0;

	public function __construct(private Legacy113Session $session){}

	public function enqueue(ModalFormRequestPacket $packet) : void{
		$data = json_decode($packet->formData, true, 64);
		$this->queue[] = new FormMenu113($packet->formId, is_array($data) ? $data : []);
	}

	public function closeAll() : void{
		$pending = $this->queue;
		$this->queue = [];
		if($this->active !== null){
			$this->finish(null);
		}
		foreach($pending as $menu){
			$this->session->getSession()->getPlayer()?->onFormSubmit($menu->id, null);
		}
	}

	public function tick() : void{
		$network = $this->session->getSession();
		$player = $network->getPlayer();
		if($player === null || !$network->getHandler() instanceof InGamePacketHandler || !$player->isAlive()){
			if($this->active !== null){
				$this->finish(null);
			}
			return;
		}
		if($this->chest !== null &&
			($player->getWorld() !== $this->world || $player->getPosition()->distanceSquared($this->chest) > 36)){
			$this->finish(null);
			return;
		}
		if($this->active === null){
			$this->active = array_shift($this->queue);
			$this->redraw = $this->showPrompt = $this->active !== null;
		}
		$menu = $this->active;
		if($menu === null || !$this->redraw || $menu->awaitingInput || hrtime(true) < $this->closeDeadline){
			return;
		}
		$this->closeDeadline = 0;
		if($menu->type !== "form" && $menu->type !== "modal" && $menu->type !== "custom_form"){
			$this->finish(null);
			return;
		}
		if($this->chest === null){
			if($player->getCurrentWindow() !== null){
				$player->removeCurrentWindow();
				return;
			}
			if(!$this->openChest($player, $menu->title())){
				$this->finish(null);
			}
			return;
		}
		if(!$this->chestSent){
			$this->session->sendPacket113(ContainerOpenPacket113::create(
				self::WINDOW, ContainerOpenPacket113::TYPE_CONTAINER, BlockPosition::fromVector3($this->chest), -1
			));
			$this->chestSent = true;
		}
		if($this->showPrompt && $menu->body() !== ""){
			$player->sendMessage(TextSanitizer113::clean($menu->body()));
		}
		$this->showPrompt = $this->redraw = false;
		$items = array_fill(0, 27, new ItemStack113(0));
		foreach($menu->buttons() as $slot => $label){
			$item = match($slot){
				FormMenu113::PREVIOUS, FormMenu113::NEXT => VanillaItems::ARROW(),
				FormMenu113::CANCEL => VanillaItems::REDSTONE_DUST(),
				default => VanillaItems::PAPER()
			};
			$items[$slot] = ItemMap113::toLegacy($item->setCustomName(self::name($label)));
		}
		$this->session->sendPacket113(ContainerSetContentPacket113::create(self::WINDOW, 0, array_values($items), []));
	}

	public function handle(Packet113 $packet) : bool{
		$menu = $this->active;
		if($packet instanceof TextPacket113 && $packet->type === TextPacket113::TYPE_CHAT && $menu?->awaitingInput === true){
			if($packet->message === "/formcancel"){
				$this->finish(null);
			}elseif($packet->message === "/formback"){
				$menu->back();
				$this->redraw = $this->showPrompt = true;
			}else{
				[$done, $answer] = $menu->answer($packet->message);
				$this->advance($done, $answer);
			}
			return true;
		}
		if($packet instanceof ContainerSetSlotPacket113 && $packet->windowId === self::WINDOW){
			if($this->chest !== null && $menu !== null && !$this->redraw){
				$this->redraw = true;
				if($packet->item->id === 0 && isset($menu->buttons()[$packet->slot])){
					$previousBody = $menu->body();
					[$done, $answer] = $menu->select($packet->slot);
					$this->advance($done, $answer, $menu->body() !== $previousBody);
					if($menu->awaitingInput){
						$this->closeChest();
						$this->session->getSession()->getPlayer()?->sendMessage("Введите ответ в чате. /formback — назад, /formcancel — закрыть.");
					}
				}
			}
			return true;
		}
		if($packet instanceof ContainerClosePacket113 && $packet->windowId === self::WINDOW){
			if($this->closeDeadline !== 0){
				$this->closeDeadline = 0;
			}elseif($this->chestSent){
				$this->finish(null, clientClosed: true);
			}
			return true;
		}
		return $this->chest !== null && ($packet instanceof ContainerSetSlotPacket113 ||
			$packet instanceof CraftingEventPacket113 || $packet instanceof DropItemPacket113 ||
			$packet instanceof MobEquipmentPacket113);
	}

	private function openChest(Player $player, string $title) : bool{
		$position = $player->getPosition()->floor();
		$chest = new Vector3($position->getFloorX(), min(255, $position->getFloorY() + 3), $position->getFloorZ());
		$world = $player->getWorld();
		if($chest->y < 0 || !$world->isInWorld($chest->getFloorX(), $chest->getFloorY(), $chest->getFloorZ())){
			return false;
		}
		$this->session->getClassicInventory()->getReconciler()->reset();
		$this->chest = $chest;
		$this->world = $world;
		$block = BlockPosition::fromVector3($chest);
		$this->session->sendPacket113(UpdateBlockPacket113::create($block, 54, (UpdateBlockPacket113::FLAG_ALL << 4) | 2));
		$tile = CompoundTag::create()
			->setString("id", "Chest")
			->setInt("x", $block->getX())
			->setInt("y", $block->getY())
			->setInt("z", $block->getZ())
			->setString("CustomName", self::name($title));
		$this->session->sendPacket113(BlockEntityDataPacket113::create($block, (new NetworkNbtSerializer())->write(new TreeRoot($tile))));
		return true;
	}

	private function closeChest(bool $clientClosed = false) : void{
		$chest = $this->chest;
		$world = $this->world;
		$this->chest = $this->world = null;
		if($chest === null || $world === null){
			return;
		}
		if($this->chestSent && !$clientClosed){
			$this->session->sendPacket113(ContainerClosePacket113::create(self::WINDOW));
			$this->closeDeadline = (int) hrtime(true) + 1_000_000_000;
		}
		$this->chestSent = false;
		$network = $this->session->getSession();
		if($network->getPlayer()?->getWorld() === $world){
			foreach($world->createBlockUpdatePackets($network->getTypeConverter(), [$chest]) as $packet){
				$network->sendDataPacket($packet);
			}
		}
		$network->getInvManager()?->syncAll();
	}

	/** @param list<string|bool|int|float|null>|int|bool|null $answer */
	private function advance(bool $done, array|int|bool|null $answer, bool $showPrompt = true) : void{
		if($done){
			$this->finish($answer);
		}else{
			$this->redraw = true;
			$this->showPrompt = $showPrompt;
		}
	}

	/** @param list<string|bool|int|float|null>|int|bool|null $answer */
	private function finish(array|int|bool|null $answer, bool $clientClosed = false) : void{
		$menu = $this->active;
		$this->active = null;
		$this->closeChest($clientClosed);
		if($menu !== null){
			$this->session->getSession()->getPlayer()?->onFormSubmit($menu->id, $answer);
		}
	}

	private static function name(string $text) : string{
		$line = explode("\n", TextSanitizer113::clean($text), 2)[0];
		return $line !== "" ? mb_substr($line, 0, 80) : "Меню";
	}
}
