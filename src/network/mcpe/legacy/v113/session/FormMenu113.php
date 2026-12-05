<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\session;

use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use function array_is_list;
use function array_slice;
use function count;
use function is_array;
use function is_float;
use function is_int;
use function is_string;
use function max;
use function min;
use function round;

/** @phpstan-type FormData array<string, mixed> */
final class FormMenu113{
	// Hotbar layout: six buttons, then previous page/back, next page and close.
	private const PAGE_SIZE = 6;
	public const PREVIOUS = 6;
	public const NEXT = 7;
	public const CANCEL = 8;

	private int $page = 0;
	private int $field = 0;
	/** @var list<string|bool|int|float|null> */
	public array $answers = [];
	public bool $awaitingInput = false;
	private ?float $slider = null;
	/** @var list<mixed> */
	private array $content;
	public readonly string $type;

	/** @param FormData $data */
	public function __construct(public readonly int $id, private readonly array $data){
		$this->type = self::text($data["type"] ?? null);
		$this->content = self::list($data["content"] ?? null);
	}

	public function title() : string{
		return self::text($this->data["title"] ?? null);
	}

	public function body() : string{
		return $this->type === "custom_form" ? self::text($this->current()["text"] ?? null) : self::text($this->data["content"] ?? null);
	}

	/** @return array<int, string> */
	public function buttons() : array{
		$field = $this->current();
		$options = match($this->type){
			"form" => self::list($this->data["buttons"] ?? null),
			"modal" => [$this->data["button1"] ?? "", $this->data["button2"] ?? ""],
			default => match($field["type"] ?? null){
				"toggle" => ["Выкл.", "Вкл."],
				"dropdown" => self::list($field["options"] ?? null),
				"step_slider" => self::list($field["steps"] ?? null),
				"slider" => ["−", (string) $this->sliderValue(), "+"],
				"input" => ["Ввести в чате", "Значение: " . self::text($field["default"] ?? null)],
				default => ["Далее"]
			}
		};
		$buttons = [];
		foreach(array_slice($options, $this->page * self::PAGE_SIZE, self::PAGE_SIZE) as $slot => $option){
			$label = is_array($option) ? ($option["text"] ?? null) : $option;
			$buttons[$slot] = self::text($label);
		}
		if($this->page > 0 || $this->field > 0){
			$buttons[self::PREVIOUS] = "Назад";
		}
		if(($this->page + 1) * self::PAGE_SIZE < count($options)){
			$buttons[self::NEXT] = "Следующая страница";
		}
		$buttons[self::CANCEL] = "Закрыть";
		return $buttons;
	}

	public function icon(int $slot) : ItemStack113{
		if($slot === self::PREVIOUS || $slot === self::NEXT){
			return FormIcon113::fromAlias("arrow");
		}
		if($slot === self::CANCEL){
			return FormIcon113::fromAlias("redstone");
		}
		if($this->type === "form"){
			$button = self::list($this->data["buttons"] ?? null)[$this->page * self::PAGE_SIZE + $slot] ?? null;
			return FormIcon113::fromImage(is_array($button) ? ($button["image"] ?? null) : null);
		}
		if($this->type === "modal"){
			return FormIcon113::fromAlias($slot === 0 ? "emerald" : "redstone");
		}
		return FormIcon113::fromAlias(match($this->current()["type"] ?? null){
			"toggle" => $slot === 0 ? "redstone" : "emerald",
			"slider" => ["flint", "emerald", "glowstone_dust"][$slot] ?? null,
			"input" => $slot === 0 ? "name_tag" : "book",
			"label" => "arrow",
			default => null
		});
	}

	/** @return array{bool, list<string|bool|int|float|null>|int|bool|null} */
	public function select(int $slot) : array{
		if(!isset($this->buttons()[$slot])){
			return [false, null];
		}
		if($slot === self::CANCEL){
			return [true, null];
		}
		if($slot === self::PREVIOUS){
			$this->back();
			return [false, null];
		}
		if($slot === self::NEXT){
			++$this->page;
			return [false, null];
		}
		$choice = $this->page * self::PAGE_SIZE + $slot;
		if($this->type === "form" || $this->type === "modal"){
			return [true, $this->type === "modal" ? $choice === 0 : $choice];
		}
		$field = $this->current();
		switch($field["type"] ?? null){
			case "input":
				if($choice === 0){
					$this->awaitingInput = true;
					return [false, null];
				}
				return $this->answer(self::text($field["default"] ?? null));
			case "slider":
				$value = $this->sliderValue();
				if($choice === 1){
					return $this->answer($value);
				}
				$step = max(0.000001, self::number($field["step"] ?? null, 1));
				$this->slider = $this->clampSlider($value + ($choice === 0 ? -$step : $step));
				return [false, null];
			case "toggle":
				return $this->answer($choice === 1);
			case "step_slider":
			case "dropdown":
				return $this->answer($choice);
			default:
				return $this->answer(null);
		}
	}

	/** @return array{bool, list<string|bool|int|float|null>|null} */
	public function answer(string|bool|int|float|null $value) : array{
		if($this->field < count($this->content)){
			$this->answers[] = $value;
			++$this->field;
		}
		$this->awaitingInput = false;
		$this->slider = null;
		$this->page = 0;
		return $this->field >= count($this->content) ? [true, $this->answers] : [false, null];
	}

	public function back() : void{
		if($this->awaitingInput){
			$this->awaitingInput = false;
		}elseif($this->page > 0){
			--$this->page;
		}elseif($this->field > 0){
			--$this->field;
			$this->answers = array_slice($this->answers, 0, $this->field);
		}
		$this->slider = null;
	}

	/** @return array<array-key, mixed> */
	private function current() : array{
		$field = $this->content[$this->field] ?? null;
		return is_array($field) ? $field : [];
	}

	private function sliderValue() : float{
		$field = $this->current();
		return $this->slider ?? $this->clampSlider(self::number($field["default"] ?? null, self::number($field["min"] ?? null, 0)));
	}

	private function clampSlider(float $value) : float{
		$field = $this->current();
		$min = self::number($field["min"] ?? null, 0);
		$max = max($min, self::number($field["max"] ?? null, $min));
		return max($min, min($max, round($value, 6)));
	}

	private static function number(mixed $value, float $default) : float{
		return is_int($value) || is_float($value) ? $value : $default;
	}

	private static function text(mixed $value) : string{
		return is_string($value) ? $value : "";
	}

	/** @return list<mixed> */
	private static function list(mixed $value) : array{
		return is_array($value) && array_is_list($value) ? $value : [];
	}
}
