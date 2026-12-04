<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\session;

use function base64_decode;
use function base64_encode;
use function is_int;
use function is_string;
use function json_encode;
use function str_contains;
use function strlen;
use function strtolower;
use const JSON_THROW_ON_ERROR;

/**
 * A 1.1 client sends only a handful of client data claims. The rest are filled with the values a classic skin
 * implies, so the claims map onto the current ClientData model. The signed JWT itself is never altered.
 */
final class Legacy113ClientData{
	private const GEOMETRY_WIDE = "geometry.humanoid.custom";
	private const GEOMETRY_SLIM = "geometry.humanoid.customSlim";

	private function __construct(){}

	/**
	 * @param mixed[] $claims
	 * @return mixed[]
	 */
	public static function upgrade(array $claims) : array{
		$skinId = is_string($claims["SkinId"] ?? null) ? $claims["SkinId"] : "Standard_Custom";
		$skinData = is_string($claims["SkinData"] ?? null) ? $claims["SkinData"] : "";
		$decoded = base64_decode($skinData, true);
		$height = $decoded !== false && strlen($decoded) === 64 * 32 * 4 ? 32 : 64;
		$slim = str_contains(strtolower($skinId), "slim") || str_contains(strtolower($skinId), "alex");
		$clientRandomId = is_int($claims["ClientRandomId"] ?? null) ? $claims["ClientRandomId"] : 0;

		$defaults = [
			"AnimatedImageData" => [],
			"ArmSize" => $slim ? "slim" : "wide",
			"CapeData" => "",
			"CapeId" => "",
			"CapeImageHeight" => 0,
			"CapeImageWidth" => 0,
			"CapeOnClassicSkin" => false,
			"DeviceId" => "legacy113-" . $clientRandomId,
			"PersonaPieces" => [],
			"PersonaSkin" => false,
			"PieceTintColors" => [],
			"PlatformOfflineId" => "",
			"PlatformOnlineId" => "",
			"PremiumSkin" => false,
			"SelfSignedId" => "",
			"SkinAnimationData" => "",
			"SkinColor" => "#0",
			"SkinGeometryData" => "",
			"SkinId" => $skinId,
			"SkinImageHeight" => $height,
			"SkinImageWidth" => 64,
			"SkinResourcePatch" => base64_encode(json_encode(
				["geometry" => ["default" => $slim ? self::GEOMETRY_SLIM : self::GEOMETRY_WIDE]],
				JSON_THROW_ON_ERROR
			)),
			"ThirdPartyName" => "",
			"UIProfile" => 0,
		];

		return $claims + $defaults;
	}
}
