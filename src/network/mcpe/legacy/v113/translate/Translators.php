<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\translate;

final class Translators{
	private function __construct(){}

	/**
	 * @return Translator[]
	 */
	public static function all() : array{
		return [
			new LoginTranslator(),
			new SpawnTranslator(),
			new MovementTranslator(),
			new ChatTranslator(),
			new PlayerTranslator(),
			new EntityTranslator(),
		];
	}
}
