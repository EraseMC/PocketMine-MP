<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\session;

use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\nbt\LittleEndianNbtSerializer;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\TreeRoot;
use pocketmine\network\mcpe\handler\InGamePacketHandler;
use pocketmine\network\mcpe\legacy\v113\convert\TextSanitizer113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetContentPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\ContainerSetSlotPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\CraftingEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\DropItemPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\InventoryActionPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MobEquipmentPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\Packet113;
use pocketmine\network\mcpe\legacy\v113\protocol\TextPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use pocketmine\network\mcpe\legacy\v113\protocol\UseItemPacket113;
use pocketmine\network\mcpe\protocol\ModalFormRequestPacket;
use function array_fill;
use function array_shift;
use function array_values;
use function explode;
use function in_array;
use function is_array;
use function json_decode;
use function mb_substr;
use function range;

/**
 * Shows forms to 1.1 clients as a hotbar menu: the buttons replace the hotbar on the client only, the player selects
 * one and uses it (right click). The server inventory is untouched and is resent when the menu ends.
 *
 * Chest menus are not used: after the 1.1 client drops a button it picked up onto its cursor, a click in the next
 * window it opens leaves it without HUD, input and (after a world change) world rendering.
 */
final class FormFallback{
	private const HOTBAR_SIZE = 9;
	/** Content of window 0 for 1.1: 36 inventory slots and 9 hotbar slots. */
	private const INVENTORY_WIRE_SIZE = 45;

	/** @var list<FormMenu113> */
	private array $queue = [];
	private ?FormMenu113 $active = null;
	private bool $redraw = false;
	private bool $showPrompt = false;
	private int $selected = 0;

	public function __construct(private Legacy113Session $session){}

	public function isActive() : bool{
		return $this->active !== null;
	}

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
		if($this->active === null){
			$this->active = array_shift($this->queue);
			if($this->active === null){
				return;
			}
			$this->session->getClassicInventory()->getReconciler()->reset();
			$this->selected = $player->getInventory()->getHeldItemIndex();
			$this->redraw = $this->showPrompt = true;
		}
		$menu = $this->active;
		if($menu->type !== "form" && $menu->type !== "modal" && $menu->type !== "custom_form"){
			$this->finish(null);
			return;
		}
		if(!$this->redraw){
			return;
		}
		if($this->showPrompt){
			$player->sendMessage(TextSanitizer113::clean("§l" . self::name($menu->title())));
			if($menu->body() !== ""){
				$player->sendMessage(TextSanitizer113::clean($menu->body()));
			}
			$player->sendMessage("§7Выбери пункт в хотбаре и нажми ПКМ.");
		}
		$this->showPrompt = $this->redraw = false;
		$this->session->sendUnfiltered113($this->contents($menu));
	}

	/**
	 * Inventory updates the server sends while a menu is shown would overwrite its buttons. They are held back; the
	 * whole inventory is resent when the menu ends.
	 */
	public function blocksOutgoing(Packet113 $packet) : bool{
		return $this->active !== null && (
			($packet instanceof ContainerSetContentPacket113 && ($packet->windowId === ContainerSetContentPacket113::WINDOW_INVENTORY || $packet->windowId === ContainerSetContentPacket113::WINDOW_HOTBAR)) ||
			($packet instanceof ContainerSetSlotPacket113 && $packet->windowId === ContainerSetContentPacket113::WINDOW_INVENTORY)
		);
	}

	public function handle(Packet113 $packet) : bool{
		$menu = $this->active;
		if($menu === null){
			return false;
		}
		if($packet instanceof TextPacket113 && $packet->type === TextPacket113::TYPE_CHAT && $menu->awaitingInput){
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
		if($packet instanceof MobEquipmentPacket113){
			if($packet->windowId === ContainerSetContentPacket113::WINDOW_INVENTORY && $packet->hotbarSlot >= 0 && $packet->hotbarSlot < self::HOTBAR_SIZE){
				$this->selected = $packet->hotbarSlot;
			}
			return true;
		}
		if($packet instanceof UseItemPacket113){
			$this->resyncClickedBlocks($packet);
			$this->activate($menu, $this->selected);
			return true;
		}
		if($packet instanceof ContainerSetSlotPacket113 || $packet instanceof DropItemPacket113 ||
			$packet instanceof CraftingEventPacket113 || $packet instanceof InventoryActionPacket113){
			// The buttons exist on the client only: put them back.
			$this->redraw = true;
			return true;
		}
		return false;
	}

	private function resyncClickedBlocks(UseItemPacket113 $packet) : void{
		if(!in_array($packet->face, Facing::ALL, true)){
			return;
		}
		$network = $this->session->getSession();
		$player = $network->getPlayer();
		$position = $packet->position;
		$clicked = new Vector3($position->getX(), $position->getY(), $position->getZ());
		if($player === null || $clicked->distanceSquared($player->getLocation()) > 256){
			return;
		}
		// A block or bucket icon can make 1.1 predict a placement before the click reaches the menu.
		$blocks = [...$clicked->sidesArray(), ...$clicked->getSide($packet->face)->sidesArray()];
		foreach($player->getWorld()->createBlockUpdatePackets($network->getTypeConverter(), $blocks) as $update){
			$network->sendDataPacket($update);
		}
	}

	private function activate(FormMenu113 $menu, int $slot) : void{
		if(!isset($menu->buttons()[$slot])){
			return;
		}
		$previousBody = $menu->body();
		[$done, $answer] = $menu->select($slot);
		if($menu->awaitingInput){
			$this->session->getSession()->getPlayer()?->sendMessage("§7Введи ответ в чат. /formback — назад, /formcancel — закрыть.");
			return;
		}
		$this->advance($done, $answer, $menu->body() !== $previousBody);
	}

	private function contents(FormMenu113 $menu) : ContainerSetContentPacket113{
		$items = array_fill(0, self::INVENTORY_WIRE_SIZE, new ItemStack113(0));
		$serializer = new LittleEndianNbtSerializer();
		foreach($menu->buttons() as $slot => $label){
			$icon = $menu->icon($slot);
			$tag = CompoundTag::create()->setTag("display", CompoundTag::create()->setString("Name", "§r" . self::name($label)));
			$items[$slot] = new ItemStack113($icon->id, $icon->meta, 1, $serializer->write(new TreeRoot($tag)));
		}
		return ContainerSetContentPacket113::create(
			ContainerSetContentPacket113::WINDOW_INVENTORY, 0, array_values($items), range(self::HOTBAR_SIZE, self::HOTBAR_SIZE * 2 - 1)
		);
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
	private function finish(array|int|bool|null $answer) : void{
		$menu = $this->active;
		$this->active = null;
		$network = $this->session->getSession();
		$this->session->getClassicInventory()->getReconciler()->reset();
		$network->getInvManager()?->syncAll();
		$network->getInvManager()?->syncSelectedHotbarSlot();
		if($menu !== null){
			$network->getPlayer()?->onFormSubmit($menu->id, $answer);
		}
	}

	private static function name(string $text) : string{
		$line = explode("\n", TextSanitizer113::clean($text), 2)[0];
		return $line !== "" ? mb_substr($line, 0, 80) : "Меню";
	}
}
