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
use pocketmine\network\mcpe\legacy\v113\session\FormMenu113;
use function array_map;
use function range;

final class FormMenu113Test extends TestCase{

	public function testSimpleFormPagesKeepAbsoluteIndex() : void{
		$menu = new FormMenu113(1, ["type" => "form", "title" => "T", "content" => "", "buttons" => array_map(fn(int $i) => ["text" => "b$i"], range(0, 29))]);
		$buttons = $menu->buttons();
		self::assertSame("b0", $buttons[0]);
		self::assertArrayHasKey(FormMenu113::NEXT, $buttons);
		self::assertArrayNotHasKey(FormMenu113::PREVIOUS, $buttons);

		self::assertSame([false, null], $menu->select(FormMenu113::NEXT));
		$buttons = $menu->buttons();
		self::assertSame("b24", $buttons[0]);
		self::assertArrayNotHasKey(FormMenu113::NEXT, $buttons);
		self::assertArrayHasKey(FormMenu113::PREVIOUS, $buttons);
		self::assertSame([true, 25], $menu->select(1));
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
