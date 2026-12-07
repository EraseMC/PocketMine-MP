<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\legacy113\session;

use PHPUnit\Framework\TestCase;
use pocketmine\item\VanillaItems;
use pocketmine\network\mcpe\legacy\v113\session\FormIcon113;
use pocketmine\network\mcpe\legacy\v113\session\FormMenu113;
use function array_map;
use function range;

final class FormMenu113Test extends TestCase{

	public function testSimpleFormPagesKeepAbsoluteIndex() : void{
		$menu = new FormMenu113(1, ["type" => "form", "title" => "T", "content" => "", "buttons" => array_map(fn(int $i) => ["text" => "b$i"], range(0, 13))]);
		$buttons = $menu->buttons();
		self::assertSame("b0", $buttons[0]);
		self::assertSame("b5", $buttons[5]);
		self::assertArrayHasKey(FormMenu113::NEXT, $buttons);
		self::assertArrayNotHasKey(FormMenu113::PREVIOUS, $buttons);
		self::assertArrayHasKey(FormMenu113::CANCEL, $buttons);

		self::assertSame([false, null], $menu->select(FormMenu113::NEXT));
		self::assertSame([false, null], $menu->select(FormMenu113::NEXT));
		$buttons = $menu->buttons();
		self::assertSame("b12", $buttons[0]);
		self::assertArrayNotHasKey(2, $buttons);
		self::assertArrayNotHasKey(FormMenu113::NEXT, $buttons);
		self::assertArrayHasKey(FormMenu113::PREVIOUS, $buttons);
		self::assertSame([true, 13], $menu->select(1));
	}

	public function testHotbarLayoutFitsNineSlots() : void{
		$menu = new FormMenu113(1, ["type" => "form", "title" => "T", "content" => "", "buttons" => array_map(fn(int $i) => ["text" => "b$i"], range(0, 40))]);
		$menu->select(FormMenu113::NEXT);
		foreach($menu->buttons() as $slot => $_){
			self::assertGreaterThanOrEqual(0, $slot);
			self::assertLessThan(9, $slot);
		}
	}

	public function testHotbarIconsFollowThePageAndKeepLegacyItemVariants() : void{
		$buttons = [];
		foreach([
			"textures/items/diamond_sword",
			"textures/items/potion_bottle_splash_heal",
			"textures/items/netherite_sword",
			"textures/items/elytra",
			"textures/ui/icon_setting",
			"textures/items/lead",
			"textures/blocks/hardened_clay_stained_blue.png"
		] as $path){
			$buttons[] = ["text" => $path, "image" => ["type" => "path", "data" => $path]];
		}
		$buttons[] = ["text" => "Календарь", "image" => ["type" => FormIcon113::ITEM_TYPE, "data" => FormIcon113::itemData(VanillaItems::ENDER_PEARL())]];
		$buttons[] = ["text" => "Повреждённая иконка", "image" => ["type" => FormIcon113::ITEM_TYPE, "data" => "9999:0"]];
		$buttons[] = ["text" => "Иконки нет"];
		$menu = new FormMenu113(1, ["type" => "form", "buttons" => $buttons]);

		foreach([276, 438, 276, 444, 356, 420, FormMenu113::NEXT => 262, FormMenu113::CANCEL => 331] as $slot => $id){
			self::assertSame($id, $menu->icon($slot)->id);
		}
		self::assertSame(21, $menu->icon(1)->meta);
		$menu->select(FormMenu113::NEXT);
		self::assertSame(159, $menu->icon(0)->id);
		self::assertSame(11, $menu->icon(0)->meta);
		self::assertSame(368, $menu->icon(1)->id);
		self::assertSame(340, $menu->icon(2)->id);
		self::assertSame(340, $menu->icon(3)->id);
		self::assertSame(262, $menu->icon(FormMenu113::PREVIOUS)->id);
		self::assertSame([true, 7], $menu->select(1));
	}

	public function testModalAnswersBoolean() : void{
		$data = ["type" => "modal", "title" => "T", "content" => "?", "button1" => "Да", "button2" => "Нет"];
		self::assertSame([true, true], (new FormMenu113(1, $data))->select(0));
		self::assertSame([true, false], (new FormMenu113(1, $data))->select(1));
		self::assertSame([true, null], (new FormMenu113(1, $data))->select(FormMenu113::CANCEL));
	}

	public function testEmptySlotIsIgnored() : void{
		$menu = new FormMenu113(1, ["type" => "form", "title" => "T", "content" => "", "buttons" => [["text" => "a"]]]);
		self::assertSame([false, null], $menu->select(5));
	}

	public function testCustomFormCollectsEveryFieldType() : void{
		$menu = new FormMenu113(1, ["type" => "custom_form", "title" => "T", "content" => [
			["type" => "label", "text" => "info"],
			["type" => "toggle", "text" => "t"],
			["type" => "dropdown", "text" => "d", "options" => ["x", "y"]],
			["type" => "step_slider", "text" => "s", "steps" => ["1", "2", "3"]],
			["type" => "slider", "text" => "r", "min" => 0, "max" => 10, "step" => 2, "default" => 4],
			["type" => "input", "text" => "i", "default" => "def"],
		]]);
		self::assertSame([false, null], $menu->select(0)); // label: "Далее"
		self::assertSame([false, null], $menu->select(1)); // toggle on
		self::assertSame([false, null], $menu->select(1)); // dropdown y
		self::assertSame([false, null], $menu->select(2)); // step 3
		self::assertSame([false, null], $menu->select(2)); // slider +
		self::assertSame("6", $menu->buttons()[1]);
		self::assertSame([false, null], $menu->select(0)); // slider -
		self::assertSame([false, null], $menu->select(0)); // slider -
		self::assertSame([false, null], $menu->select(1)); // slider accept 2
		self::assertSame([false, null], $menu->select(0)); // input: type in chat
		self::assertTrue($menu->awaitingInput);
		self::assertSame([true, [null, true, 1, 2, 2.0, "typed"]], $menu->answer("typed"));
	}

	public function testBackDropsLastAnswer() : void{
		$menu = new FormMenu113(1, ["type" => "custom_form", "title" => "T", "content" => [
			["type" => "toggle", "text" => "a"],
			["type" => "toggle", "text" => "b"],
		]]);
		$menu->select(1);
		self::assertSame([true], $menu->answers);
		$menu->select(FormMenu113::PREVIOUS);
		self::assertSame([], $menu->answers);
		$menu->select(0);
		self::assertSame([true, [false, true]], $menu->select(1));
	}

	public function testInputDefaultButtonUsesDefault() : void{
		$menu = new FormMenu113(1, ["type" => "custom_form", "title" => "T", "content" => [["type" => "input", "text" => "i", "default" => "abc"]]]);
		self::assertSame([true, ["abc"]], $menu->select(1));
	}

	public function testBrokenDataDoesNotThrow() : void{
		$menu = new FormMenu113(1, ["type" => "custom_form", "content" => "oops"]);
		self::assertSame([true, []], $menu->answer(null));
		$menu = new FormMenu113(2, []);
		self::assertSame("", $menu->type);
		self::assertArrayHasKey(FormMenu113::CANCEL, $menu->buttons());
	}
}
