<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\convert;

use pocketmine\network\mcpe\legacy\v113\protocol\MobEffectPacket113;

final class EffectMap113{
	public static function toLegacy(int $effect) : ?int{
		return $effect >= MobEffectPacket113::EFFECT_SPEED && $effect <= MobEffectPacket113::EFFECT_LEVITATION ? $effect : null;
	}
}
