<?php

/*
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\legacy\v113\session;

use pmmp\encoding\BE;
use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use pmmp\encoding\DataDecodeException;
use pmmp\encoding\VarInt;
use pocketmine\entity\Attribute;
use pocketmine\network\mcpe\cache\ChunkCache;
use pocketmine\network\mcpe\handler\InGamePacketHandler;
use pocketmine\network\mcpe\legacy\v113\inventory\ClassicInventoryBridge;
use pocketmine\network\mcpe\legacy\v113\Legacy113;
use pocketmine\network\mcpe\legacy\v113\Legacy113Compressor;
use pocketmine\network\mcpe\legacy\v113\protocol\AnimatePacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\FullChunkDataPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\InteractPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\LevelSoundEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\LoginPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\MovePlayerPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\Packet113;
use pocketmine\network\mcpe\legacy\v113\protocol\PacketPool113;
use pocketmine\network\mcpe\legacy\v113\protocol\PlayerActionPacket113;
use pocketmine\network\mcpe\legacy\v113\serializer\Chunk113Serializer;
use pocketmine\network\mcpe\legacy\v113\translate\TranslatorRegistry;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\ClientboundPacket;
use pocketmine\network\mcpe\protocol\PacketDecodeException;
use pocketmine\network\mcpe\protocol\serializer\PacketBatch;
use pocketmine\network\mcpe\protocol\ServerboundPacket;
use pocketmine\network\mcpe\protocol\SetTitlePacket;
use pocketmine\network\mcpe\protocol\TextPacket;
use pocketmine\network\mcpe\protocol\types\InputMode;
use pocketmine\network\FilterNoisyPacketException;
use pocketmine\network\PacketHandlingException;
use pocketmine\player\Player;
use pocketmine\world\format\Chunk;
use pocketmine\world\World;
use function base64_encode;
use function get_class;
use function in_array;
use function is_int;
use function ord;
use function substr;

/**
 * Bridges a protocol 113 client to the rest of the server: its packets are decoded with the 113 codec and upgraded
 * to the packets the server handles for every other client; the server's packets are downgraded on the way out.
 */
final class Legacy113Session{
	/**
	 * The 1.1 client crashes now and then while it builds its first terrain; these packets wait until it reports
	 * its first movement, so they never land while the world is still loading.
	 */
	private const HELD_UNTIL_READY = [
		TextPacket::class => true,
		SetTitlePacket::class => true,
	];

	/**
	 * The 1.1 client runs hunger on its own and only takes the server's values when they arrive, while the server
	 * sends them only when they change. Where the server never drains food (exhaustion cancelled, as in PvP), the
	 * client starved on its own, so these attributes are sent again this often.
	 */
	private const HUNGER_RESYNC_TICKS = 10;
	/**
	 * The 1.1 client answers every inventory update with its own view of the changed slots. With a high ping the
	 * answer to an older inventory (the lobby) can arrive after a world or game mode change has replaced it, and the
	 * client keeps the old items in its hotbar. The whole inventory is sent again this long after such a change.
	 */
	private const INVENTORY_RESYNC_TICKS = 10;
	private const MOVEMENT_ACTIONS = [
		PlayerActionPacket113::ACTION_JUMP,
		PlayerActionPacket113::ACTION_START_SPRINT,
		PlayerActionPacket113::ACTION_STOP_SPRINT,
		PlayerActionPacket113::ACTION_START_SNEAK,
		PlayerActionPacket113::ACTION_STOP_SNEAK
	];
	private const HUNGER_ATTRIBUTES = [Attribute::HUNGER, Attribute::SATURATION, Attribute::EXHAUSTION];

	private static ?PacketPool113 $pool = null;
	private static ?Chunk113Serializer $chunkSerializer = null;
	private int $hungerResyncTicks = 0;
	private int $inventoryResyncTicks = 0;
	private ?int $inventoryWorldId = null;

	private TranslatorRegistry $translators;
	private ByteBufferWriter $writer;
	private InputSynthesizer $inputSynthesizer;
	private bool $inputModeKnown = false;
	private bool $legAnimation = true;
	private EntityState $entityState;
	private InventoryState $inventoryState;
	private ClassicInventoryBridge $classicInventory;
	private FormFallback $formFallback;
	private ScoreboardFallback $scoreboardFallback;
	private BlockInteractionState $blockInteractionState;
	private ?PacketCapture113 $capture;
	private int $pendingSwings = 0;
	private int $pendingTargets = 0;
	private ?int $swingNotifierId = null;
	/**
	 * A use of the held item in the air, waiting for the rotation of the same client tick. The 1.1 client sends
	 * UseItem before that tick's MovePlayer, so a pearl or potion thrown right after a flick would fly along the
	 * previous view direction.
	 * @phpstan-var (\Closure() : list<ServerboundPacket>)|null
	 */
	private ?\Closure $pendingAirUse = null;
	private bool $ready = false;
	/** @var ClientboundPacket[] */
	private array $held = [];
	/** @phpstan-var array<string, true> */
	private array $reported = [];

	public function __construct(
		private NetworkSession $session,
		?TranslatorRegistry $translators = null
	){
		$this->translators = $translators ?? TranslatorRegistry::default();
		$this->writer = new ByteBufferWriter();
		$this->inputSynthesizer = new InputSynthesizer();
		$this->entityState = new EntityState();
		$this->inventoryState = new InventoryState();
		$this->classicInventory = new ClassicInventoryBridge($this);
		$this->formFallback = new FormFallback($this);
		$this->scoreboardFallback = new ScoreboardFallback();
		$this->blockInteractionState = new BlockInteractionState();
		$this->capture = PacketCapture113::open($session->getIp() . "-" . $session->getPort());
	}

	public function getSession() : NetworkSession{ return $this->session; }

	public function getInputSynthesizer() : InputSynthesizer{
		if(!$this->inputModeKnown && ($info = $this->session->getPlayerInfo()) !== null){
			$mode = $info->getExtraData()["CurrentInputMode"] ?? null;
			$this->inputSynthesizer->setInputMode((is_int($mode) ? InputMode::tryFrom($mode) : null) ?? InputMode::MOUSE_KEYBOARD);
			$this->inputModeKnown = true;
		}
		return $this->inputSynthesizer;
	}

	public function getEntityState() : EntityState{ return $this->entityState; }

	public function getInventoryState() : InventoryState{ return $this->inventoryState; }

	public function getClassicInventory() : ClassicInventoryBridge{ return $this->classicInventory; }

	public function getFormFallback() : FormFallback{ return $this->formFallback; }

	/** Whether other players are sent with their ground flag, which animates their legs when they walk. */
	public function showsLegAnimation() : bool{ return $this->legAnimation; }

	public function setLegAnimation(bool $enabled) : void{ $this->legAnimation = $enabled; }
	public function getScoreboardFallback() : ScoreboardFallback{ return $this->scoreboardFallback; }

	public function tickUi() : void{
		$this->flushAirUse();
		$this->formFallback->tick();
		$this->scoreboardFallback->tick($this);
		$this->resyncHunger();
		$this->resyncInventory();
	}

	/** Sends the whole inventory again a little later; see INVENTORY_RESYNC_TICKS. */
	public function scheduleInventoryResync() : void{
		$this->inventoryResyncTicks = self::INVENTORY_RESYNC_TICKS;
	}

	private function resyncInventory() : void{
		$player = $this->session->getPlayer();
		if($player === null || !$player->isConnected()){
			return;
		}
		$worldId = $player->getWorld()->getId();
		if($worldId !== $this->inventoryWorldId){
			if($this->inventoryWorldId !== null){
				$this->scheduleInventoryResync();
			}
			$this->inventoryWorldId = $worldId;
		}
		if($this->inventoryResyncTicks > 0 && --$this->inventoryResyncTicks === 0){
			$this->classicInventory->getReconciler()->reset();
			$this->session->getInvManager()?->requestSyncAll();
		}
	}

	private function resyncHunger() : void{
		if(++$this->hungerResyncTicks < self::HUNGER_RESYNC_TICKS){
			return;
		}
		$this->hungerResyncTicks = 0;
		$player = $this->session->getPlayer();
		if(!$this->ready || $player === null || !$player->isAlive()){
			return;
		}
		$attributes = $player->getAttributeMap();
		foreach(self::HUNGER_ATTRIBUTES as $id){
			$attributes->get($id)?->markSynchronized(false);
		}
	}

	public function sendCraftingData() : void{
		$this->classicInventory->sendCraftingData();
	}

	public function sendPacket113(Packet113 $packet) : void{
		if($this->formFallback->blocksOutgoing($packet)){
			return;
		}
		$this->sendUnfiltered113($packet);
	}

	/** Sends a packet that may change what a hotbar menu shows: used by the menu itself. */
	public function sendUnfiltered113(Packet113 $packet) : void{
		$this->session->addToSendBuffer($this->encodePacket($packet));
	}

	public function sendRaw(string $buffer) : void{
		$this->capture?->record("out", $buffer);
		$this->session->addToSendBuffer($buffer);
	}

	public function getBlockInteractionState() : BlockInteractionState{ return $this->blockInteractionState; }

	public function queueSwing(bool $targeted) : void{
		$handler = $this->session->getHandler();
		$player = $this->session->getPlayer();
		if(!($handler instanceof InGamePacketHandler) || $player === null || !$player->isAlive()){
			return;
		}
		if($targeted){
			if($this->pendingSwings > 0){
				--$this->pendingSwings;
			}else{
				++$this->pendingTargets;
			}
		}elseif($this->pendingTargets > 0){
			--$this->pendingTargets;
		}else{
			++$this->pendingSwings;
		}
		if($this->swingNotifierId !== null){
			return;
		}
		// Interact and Animate can arrive in either order. Wait until RakLib has drained queued input.
		$sleeper = $player->getServer()->getTickSleeper();
		$notifier = $sleeper->addNotifier(function() use ($sleeper, $handler) : void{
			$sleeper->removeNotifier($this->swingNotifierId ?? throw new \LogicException("Missing swing notifier"));
			$swings = $this->pendingSwings;
			$this->pendingSwings = $this->pendingTargets = 0;
			$this->swingNotifierId = null;
			while($swings-- > 0 && $this->session->isConnected() && $this->session->getHandler() === $handler){
				foreach($this->inputSynthesizer->missedSwing() as $input){
					$this->session->handleUpgradedPacket($input);
					if(!$this->session->isConnected() || $this->session->getHandler() !== $handler){
						break 2;
					}
				}
			}
		});
		$this->swingNotifierId = $notifier->getNotifierId();
		$notifier->createNotifier()->wakeupSleeper();
	}

	/**
	 * Without a MovePlayer in the same batch (the view did not change) the use runs on the next network tick,
	 * after all queued input and before entities move.
	 * @phpstan-param \Closure() : list<ServerboundPacket> $build
	 */
	public function deferAirUse(\Closure $build) : void{
		$this->flushAirUse();
		$this->pendingAirUse = $build;
	}

	public function flushAirUse() : void{
		$build = $this->pendingAirUse;
		$this->pendingAirUse = null;
		if($build === null){
			return;
		}
		foreach($build() as $packet){
			if(!$this->session->isConnected()){
				return;
			}
			$this->session->handleUpgradedPacket($packet);
		}
	}

	/**
	 * Packets the 1.1 client sends between UseItem and the MovePlayer of the same tick. Anything else (inventory,
	 * equipment) must see the use already applied.
	 */
	private static function precedesRotation(Packet113 $packet) : bool{
		return $packet instanceof AnimatePacket113 || $packet instanceof LevelSoundEventPacket113 ||
			($packet instanceof PlayerActionPacket113 && in_array($packet->action, self::MOVEMENT_ACTIONS, true));
	}

	/**
	 * Whether a decompressed initial batch holds the login of a protocol 113 client: one packet whose single-byte
	 * ID is followed directly by the big-endian protocol version (current logins put a varint header there).
	 */
	public static function isLoginBatch(string $batch) : bool{
		try{
			$reader = new ByteBufferReader($batch);
			$length = VarInt::readUnsignedInt($reader);
			if($length < 5 || $length > $reader->getUnreadLength()){
				return false;
			}
			$body = $reader->readByteArray($length);
		}catch(DataDecodeException){
			return false;
		}
		if(ord($body[0]) !== LoginPacket113::NETWORK_ID){
			return false;
		}
		return BE::readSignedInt(new ByteBufferReader(substr($body, 1, 4))) === Legacy113::PROTOCOL;
	}

	private static function pool() : PacketPool113{
		return self::$pool ??= new PacketPool113();
	}

	/**
	 * @throws PacketHandlingException
	 * @throws FilterNoisyPacketException
	 */
	public function handleBuffer(string $buffer) : void{
		$this->capture?->record("in", $buffer);
		$packet = self::pool()->getPacket($buffer);
		if($packet === null){
			throw new PacketHandlingException("Unknown 1.1 packet: " . base64_encode(substr($buffer, 0, 64)));
		}
		$reader = new ByteBufferReader($buffer);
		try{
			$packet->decode($reader);
		}catch(DataDecodeException | \UnexpectedValueException $e){
			throw PacketHandlingException::wrap($e, "Error decoding 1.1 " . $packet->getName());
		}
		if($reader->getUnreadLength() > 0){
			$this->session->getLogger()->debug("Still " . $reader->getUnreadLength() . " bytes unread in 1.1 " . $packet->getName());
		}

		if($packet instanceof InteractPacket113 && $packet->action === InteractPacket113::ACTION_MOUSEOVER){
			// The Windows 10 client sends a hover update every frame (hundreds per second), which would exhaust the
			// game packet rate limit within seconds. It carries nothing the server uses; marking it noisy lets
			// NetworkSession drop identical repeats before they are counted.
			throw new FilterNoisyPacketException();
		}
		if($this->pendingAirUse !== null && !$packet instanceof MovePlayerPacket113 && !self::precedesRotation($packet)){
			$this->flushAirUse();
			if(!$this->session->isConnected()){
				return;
			}
		}
		if($this->formFallback->handle($packet)){
			return;
		}
		$upgrader = $this->translators->getUpgrader($packet::class);
		if($upgrader === null){
			if(!$this->translators->isIgnored($packet::class)){
				$this->reportOnce("No upgrade for 1.1 " . $packet->getName());
			}
			return;
		}
		try{
			$upgradedPackets = $upgrader($packet, $this);
		}catch(PacketDecodeException | \UnexpectedValueException | \InvalidArgumentException $e){
			throw PacketHandlingException::wrap($e, "Error upgrading 1.1 " . $packet->getName());
		}
		foreach($upgradedPackets as $upgraded){
			$this->session->handleUpgradedPacket($upgraded);
			if(!$this->session->isConnected()){
				return;
			}
		}
		if($packet instanceof MovePlayerPacket113){
			$this->flushAirUse();
		}
	}

	/**
	 * @return string[] encoded protocol 113 packets
	 * @phpstan-return list<string>
	 */
	public function encode(ClientboundPacket $packet) : array{
		if(!$this->ready && isset(self::HELD_UNTIL_READY[$packet::class])){
			$this->held[] = $packet;
			return [];
		}
		$downgrader = $this->translators->getDowngrader($packet::class);
		if($downgrader === null){
			if(!$this->translators->isDropped($packet::class)){
				$this->reportOnce("No 1.1 translation for " . get_class($packet));
			}
			return [];
		}
		$buffers = [];
		foreach($downgrader($packet, $this) as $legacy){
			if(!$this->formFallback->blocksOutgoing($legacy)){
				$buffers[] = $this->encodePacket($legacy);
			}
		}
		return $buffers;
	}

	public function encodePacket(Packet113 $packet) : string{
		$this->writer->clear();
		$packet->encode($this->writer);
		$buffer = $this->writer->getData();
		$this->capture?->record("out", $buffer);
		return $buffer;
	}

	/**
	 * Returns the compressed batch carrying the chunk in protocol 113 form, or null if the chunk is not loaded.
	 * The batch is the same for every 1.1 client, so it is kept in the world's chunk cache of the 1.1 compressor under
	 * protocol 113 and built again only after the chunk changes.
	 */
	public function prepareChunk(World $world, int $chunkX, int $chunkZ) : ?string{
		$compressor = Legacy113Compressor::getInstance();
		return ChunkCache::getInstance($world, $compressor)->requestSync($chunkX, $chunkZ, Legacy113::PROTOCOL,
			function(Chunk $chunk) use ($chunkX, $chunkZ, $compressor) : string{
				$data = (self::$chunkSerializer ??= new Chunk113Serializer())->serialize($chunk, $chunkX, $chunkZ);
				$stream = new ByteBufferWriter();
				PacketBatch::encodeRaw($stream, [$this->encodePacket(FullChunkDataPacket113::create($chunkX, $chunkZ, $data))]);
				return $compressor->compress($stream->getData());
			}
		);
	}

	public function isReady() : bool{ return $this->ready; }

	/**
	 * Called once the client has finished loading its world (its first movement). Releases held packets.
	 */
	public function markReady() : void{
		if($this->ready){
			return;
		}
		$this->ready = true;
		$held = $this->held;
		$this->held = [];
		foreach($held as $packet){
			foreach($this->encode($packet) as $buffer){
				$this->session->addToSendBuffer($buffer);
			}
		}
	}

	private function reportOnce(string $message) : void{
		if(!isset($this->reported[$message])){
			$this->reported[$message] = true;
			$this->session->getLogger()->debug($message);
		}
	}
}
