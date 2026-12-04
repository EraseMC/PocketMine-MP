<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\protocol;

use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use pmmp\encoding\LE;
use pmmp\encoding\VarInt;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\legacy\v113\protocol\serializer\Serializer113;
use pocketmine\network\mcpe\protocol\types\BlockPosition;

final class StartGamePacket113 extends Packet113 implements Clientbound113{
	public const NETWORK_ID = 0x0B;

	public int $entityUniqueId = 0;
	public int $entityRuntimeId = 0;
	public int $playerMode = 0;
	public Vector3 $position;
	public float $pitch = 0.0;
	public float $yaw = 0.0;
	public int $seed = 0;
	public int $dimension = 0;
	public int $generator = 0;
	public int $worldMode = 0;
	public int $difficulty = 0;
	public BlockPosition $spawn;
	public bool $achievementsDisabled = false;
	public int $dayCycleStopTime = 0;
	public bool $edu = false;
	public float $rain = 0.0;
	public float $lightning = 0.0;
	public bool $commands = false;
	public bool $texturePacksRequired = false;
	/** @var array<string, bool|int|float> */
	public array $gameRules = [];
	public string $levelId = "";
	public string $worldName = "";
	public string $premiumTemplateId = "";
	public bool $unknown = false;
	public int $tick = 0;

	/**
	 * @param array<string, bool|int|float> $gameRules
	 */
	public static function create(int $entityUniqueId, int $entityRuntimeId, int $playerMode, Vector3 $position, float $pitch, float $yaw, int $seed, int $dimension, int $generator, int $worldMode, int $difficulty, BlockPosition $spawn, bool $achievementsDisabled, int $dayCycleStopTime, bool $edu, float $rain, float $lightning, bool $commands, bool $texturePacksRequired, array $gameRules, string $levelId, string $worldName, string $premiumTemplateId, bool $unknown, int $tick) : self{
		$result = new self();
		$result->entityUniqueId = $entityUniqueId;
		$result->entityRuntimeId = $entityRuntimeId;
		$result->playerMode = $playerMode;
		$result->position = $position;
		$result->pitch = $pitch;
		$result->yaw = $yaw;
		$result->seed = $seed;
		$result->dimension = $dimension;
		$result->generator = $generator;
		$result->worldMode = $worldMode;
		$result->difficulty = $difficulty;
		$result->spawn = $spawn;
		$result->achievementsDisabled = $achievementsDisabled;
		$result->dayCycleStopTime = $dayCycleStopTime;
		$result->edu = $edu;
		$result->rain = $rain;
		$result->lightning = $lightning;
		$result->commands = $commands;
		$result->texturePacksRequired = $texturePacksRequired;
		$result->gameRules = $gameRules;
		$result->levelId = $levelId;
		$result->worldName = $worldName;
		$result->premiumTemplateId = $premiumTemplateId;
		$result->unknown = $unknown;
		$result->tick = $tick;
		return $result;
	}

	protected function decodePayload(ByteBufferReader $in) : void{
		$this->entityUniqueId = Serializer113::readUniqueId($in);
		$this->entityRuntimeId = Serializer113::readRuntimeId($in);
		$this->playerMode = VarInt::readSignedInt($in);
		$this->position = Serializer113::readVector3f($in);
		$this->pitch = LE::readFloat($in);
		$this->yaw = LE::readFloat($in);
		$this->seed = VarInt::readSignedInt($in);
		$this->dimension = VarInt::readSignedInt($in);
		$this->generator = VarInt::readSignedInt($in);
		$this->worldMode = VarInt::readSignedInt($in);
		$this->difficulty = VarInt::readSignedInt($in);
		$this->spawn = Serializer113::readBlockPosition($in);
		$this->achievementsDisabled = Serializer113::readBool($in);
		$this->dayCycleStopTime = VarInt::readSignedInt($in);
		$this->edu = Serializer113::readBool($in);
		$this->rain = LE::readFloat($in);
		$this->lightning = LE::readFloat($in);
		$this->commands = Serializer113::readBool($in);
		$this->texturePacksRequired = Serializer113::readBool($in);
		$this->gameRules = Serializer113::readGameRules($in);
		$this->levelId = Serializer113::readString($in);
		$this->worldName = Serializer113::readString($in);
		$this->premiumTemplateId = Serializer113::readString($in);
		$this->unknown = Serializer113::readBool($in);
		$this->tick = LE::readSignedLong($in);
	}

	protected function encodePayload(ByteBufferWriter $out) : void{
		Serializer113::writeUniqueId($out, $this->entityUniqueId);
		Serializer113::writeRuntimeId($out, $this->entityRuntimeId);
		VarInt::writeSignedInt($out, $this->playerMode);
		Serializer113::writeVector3f($out, $this->position);
		LE::writeFloat($out, $this->pitch);
		LE::writeFloat($out, $this->yaw);
		VarInt::writeSignedInt($out, $this->seed);
		VarInt::writeSignedInt($out, $this->dimension);
		VarInt::writeSignedInt($out, $this->generator);
		VarInt::writeSignedInt($out, $this->worldMode);
		VarInt::writeSignedInt($out, $this->difficulty);
		Serializer113::writeBlockPosition($out, $this->spawn);
		Serializer113::writeBool($out, $this->achievementsDisabled);
		VarInt::writeSignedInt($out, $this->dayCycleStopTime);
		Serializer113::writeBool($out, $this->edu);
		LE::writeFloat($out, $this->rain);
		LE::writeFloat($out, $this->lightning);
		Serializer113::writeBool($out, $this->commands);
		Serializer113::writeBool($out, $this->texturePacksRequired);
		Serializer113::writeGameRules($out, $this->gameRules);
		Serializer113::writeString($out, $this->levelId);
		Serializer113::writeString($out, $this->worldName);
		Serializer113::writeString($out, $this->premiumTemplateId);
		Serializer113::writeBool($out, $this->unknown);
		LE::writeSignedLong($out, $this->tick);
	}
}
