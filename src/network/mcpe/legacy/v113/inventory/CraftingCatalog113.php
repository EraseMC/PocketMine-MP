<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __  ____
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

namespace pocketmine\network\mcpe\legacy\v113\inventory;

use pmmp\encoding\ByteBufferWriter;
use pocketmine\crafting\CraftingManager;
use pocketmine\crafting\CraftingRecipe;
use pocketmine\crafting\ExactRecipeIngredient;
use pocketmine\crafting\FurnaceType;
use pocketmine\crafting\RecipeIngredient;
use pocketmine\crafting\ShapedRecipe;
use pocketmine\crafting\ShapelessRecipe;
use pocketmine\crafting\ShapelessRecipeType;
use pocketmine\crafting\TagWildcardRecipeIngredient;
use pocketmine\crafting\MetaWildcardRecipeIngredient;
use pocketmine\data\bedrock\ItemTagToIdMap;
use pocketmine\data\bedrock\item\ItemTypeSerializeException;
use pocketmine\item\Item;
use pocketmine\item\StringToItemParser;
use pocketmine\network\mcpe\legacy\v113\convert\ItemMap113;
use pocketmine\network\mcpe\legacy\v113\protocol\CraftingDataPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\CraftingEventPacket113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\ItemStack113;
use pocketmine\network\mcpe\legacy\v113\protocol\types\Recipe113;
use Ramsey\Uuid\Uuid;
use pocketmine\utils\Utils;
use pocketmine\world\format\io\GlobalItemDataHandlers;
use function array_key_exists;
use function array_map;
use function array_merge;
use function array_values;
use function count;
use function intdiv;
use function max;
use function serialize;

final class CraftingCatalog113{
	private const MAX_REPETITIONS = 64;
	private const MAX_VARIANTS = 256;

	/** @var \WeakMap<CraftingManager, self|false>|null */
	private static ?\WeakMap $cache = null;
	/** @var array<string, array{CraftingRecipe, Recipe113, list<Item>, list<Item>}> */
	private array $recipes = [];
	/** @var list<Recipe113> */
	private array $entries = [];
	/** @var array<string, list<array{Item, ItemStack113}>> */
	private array $wildcards = [];
	/** @var array<string, list<Item>>|null */
	private ?array $variantsByName = null;
	/** @var array<int, ItemStack113|null> */
	private array $exact = [];
	private ?string $encoded = null;

	public static function get(CraftingManager $manager) : self{
		$cache = self::$cache ??= new \WeakMap();
		if(!$cache->offsetExists($manager)){
			$ref = \WeakReference::create($manager);
			$manager->getRecipeRegisteredCallbacks()->add(static function() use ($cache, $ref) : void{
				if(($manager = $ref->get()) !== null){
					$cache[$manager] = false;
				}
			});
		}
		$cached = $cache[$manager] ?? false;
		return $cached !== false ? $cached : ($cache[$manager] = new self($manager));
	}

	private function __construct(CraftingManager $manager){
		foreach($manager->getCraftingRecipeIndex() as $recipe){
			if($recipe instanceof ShapedRecipe){
				if($recipe->getWidth() <= 3 && $recipe->getHeight() <= 3){
					$this->addCrafting($recipe, array_merge(...$recipe->getIngredientMap()), $recipe->getResults(), $recipe->getWidth(), $recipe->getHeight());
				}
			}elseif($recipe instanceof ShapelessRecipe && $recipe->getType() === ShapelessRecipeType::CRAFTING && $recipe->getIngredientCount() <= 9){
				$this->addCrafting($recipe, $recipe->getIngredientList(), $recipe->getResults(), 0, 0);
			}
		}

		$furnaceInputs = [];
		foreach($manager->getFurnaceRecipeManager(FurnaceType::FURNACE)->getAll() as $recipe){
			$result = $this->exact($recipe->getResult());
			if($result === null){
				continue;
			}
			foreach($this->options($recipe->getInput()) as [, $input]){
				$key = ClassicCraft::key($input);
				if(!isset($furnaceInputs[$key])){
					$furnaceInputs[$key] = true;
					$this->entries[] = new Recipe113(CraftingDataPacket113::ENTRY_FURNACE_DATA, output: [$result], inputId: $input->id, inputDamage: $input->meta);
				}
			}
		}
		$this->wildcards = [];
		$this->variantsByName = null;
		$this->exact = [];
	}

	public function packet() : CraftingDataPacket113{
		return CraftingDataPacket113::create($this->entries, true);
	}

	public function encoded() : string{
		if($this->encoded === null){
			$writer = new ByteBufferWriter();
			$this->packet()->encode($writer);
			$this->encoded = $writer->getData();
		}
		return $this->encoded;
	}

	/**
	 * @param list<RecipeIngredient|null> $ingredients
	 * @param list<Item> $results
	 */
	private function addCrafting(CraftingRecipe $recipe, array $ingredients, array $results, int $width, int $height) : void{
		$wireOutput = [];
		foreach($results as $item){
			$wire = $this->exact($item);
			if($wire === null){
				return;
			}
			$wireOutput[] = $wire;
		}
		if($wireOutput === [] || count($wireOutput) > 9){
			return;
		}

		$type = $width === 0 ? CraftingDataPacket113::ENTRY_SHAPELESS : CraftingDataPacket113::ENTRY_SHAPED;
		$variants = [[[], [], []]];
		foreach($ingredients as $ingredient){
			$next = [];
			foreach($variants as [$items, $wireItems, $chosen]){
				if($ingredient === null){
					$wireItems[] = new ItemStack113(0);
					$next[] = [$items, $wireItems, $chosen];
					continue;
				}
				$key = (string) $ingredient;
				$options = isset($chosen[$key]) ? [$chosen[$key]] : $this->options($ingredient);
				foreach($options as [$choiceItem, $choiceWire]){
					$choice = $chosen;
					$choice[$key] = [$choiceItem, $choiceWire];
					$next[] = [[...$items, $choiceItem], [...$wireItems, $choiceWire], $choice];
					if(count($next) > self::MAX_VARIANTS){
						return;
					}
				}
			}
			$variants = $next;
		}

		foreach($variants as [$items, $wireItems, $_]){
			if($items === []){
				continue;
			}
			$uuid = Uuid::uuid5(Uuid::NAMESPACE_OID, "erasemc:legacy113:" . serialize([$type, $width, $height, $wireItems, $wireOutput]));
			$key = $uuid->toString();
			if(!isset($this->recipes[$key])){
				$entry = new Recipe113($type, $wireItems, $wireOutput, $uuid, $width, $height);
				$this->recipes[$key] = [$recipe, $entry, $items, $results];
				$this->entries[] = $entry;
			}
		}
	}

	/** @return list<array{Item, ItemStack113}> */
	private function options(RecipeIngredient $ingredient) : array{
		if($ingredient instanceof ExactRecipeIngredient){
			$item = $ingredient->getItem();
			$wire = $this->exact($item);
			return $wire !== null ? [[$item, $wire]] : [];
		}
		if(!$ingredient instanceof TagWildcardRecipeIngredient && !$ingredient instanceof MetaWildcardRecipeIngredient){
			return [];
		}
		$key = (string) $ingredient;
		if(isset($this->wildcards[$key])){
			return $this->wildcards[$key];
		}
		$options = [];
		$variants = $this->variantsByName ??= self::indexVariants();
		$names = $ingredient instanceof TagWildcardRecipeIngredient ?
			ItemTagToIdMap::getInstance()->getIdsForTag($ingredient->getTagName()) : [$ingredient->getItemId()];
		foreach($names as $name){
			foreach($variants[$name] ?? [] as $item){
				if(($wire = $this->exact($item)) !== null){
					$options[ClassicCraft::key($wire)] ??= [$item, $wire];
				}
			}
		}
		return $this->wildcards[$key] = array_values($options);
	}

	/** @return array<string, list<Item>> */
	private static function indexVariants() : array{
		$parser = StringToItemParser::getInstance();
		$serializer = GlobalItemDataHandlers::getSerializer();
		$index = $seen = [];
		foreach($parser->getKnownAliases() as $alias){
			$item = $parser->parse((string) $alias);
			if($item === null || $item->isNull() || $item->hasNamedTag() || isset($seen[$item->getStateId()])){
				continue;
			}
			$seen[$item->getStateId()] = true;
			try{
				$name = $serializer->serializeType($item)->getName();
			}catch(ItemTypeSerializeException){
				continue;
			}
			$index[$name][] = $item->setCount(1);
		}
		return $index;
	}

	private function exact(Item $item) : ?ItemStack113{
		if($item->isNull() || $item->getCount() > 255){
			return null;
		}
		if($item->hasNamedTag()){
			return ItemMap113::toExactLegacy($item);
		}
		$state = $item->getStateId();
		if(!array_key_exists($state, $this->exact)){
			$this->exact[$state] = ItemMap113::toExactLegacy((clone $item)->setCount(1));
		}
		$wire = $this->exact[$state];
		if($wire === null || $item->getCount() === 1){
			return $wire;
		}
		return ItemStack113::fromWire($wire->id, $wire->meta, $item->getCount(), $wire->nbt, $wire->canPlaceOn, $wire->canDestroy);
	}

	/** @param array<string, int> $pendingIngredients */
	public function resolve(CraftingEventPacket113 $packet, int $gridWidth, array $pendingIngredients = []) : ?ClassicCraft{
		$data = $this->recipes[$packet->recipe->toString()] ?? null;
		if($data === null || count($packet->input) > 9 || count($packet->output) > 9 ||
			($packet->type !== CraftingDataPacket113::ENTRY_SHAPELESS && $packet->type !== CraftingDataPacket113::ENTRY_SHAPED)){
			return null;
		}
		$output = self::wireCounts($packet->output);
		$craft = $this->resolveRecipe($data, $packet, $gridWidth, $output);
		if($craft !== null || $pendingIngredients === [] || self::iterations($output, ClassicCraft::wireCounts($data[3])) > 0){
			return $craft;
		}

		// In manual crafting, 1.1.5 can report the UUID of another advertised recipe.
		foreach($this->recipes as $candidate){
			$craft = $this->resolveRecipe($candidate, $packet, $gridWidth, $output);
			if($craft === null){
				continue;
			}
			foreach(Utils::stringifyKeys(ClassicCraft::wireCounts($craft->ingredients)) as $key => $count){
				if(($pendingIngredients[$key] ?? 0) < $count){
					continue 2;
				}
			}
			return $craft;
		}
		return null;
	}

	/**
	 * @param array{CraftingRecipe, Recipe113, list<Item>, list<Item>} $data
	 * @param array<string, int> $output
	 */
	private function resolveRecipe(array $data, CraftingEventPacket113 $packet, int $gridWidth, array $output) : ?ClassicCraft{
		[$recipe, $entry, $ingredients, $results] = $data;
		if(max($entry->width, $entry->height) > $gridWidth || count($ingredients) > $gridWidth ** 2){
			return null;
		}

		$repetitions = self::iterations($output, ClassicCraft::wireCounts($results));
		if($repetitions < 1 || $repetitions > self::MAX_REPETITIONS){
			return null;
		}

		// 113 implementations validate ingredients against the server inventory; some clients leave this list empty.
		if($packet->input !== []){
			$inputCount = self::iterations(self::wireCounts($packet->input), ClassicCraft::wireCounts($ingredients));
			if($inputCount !== 1 && $inputCount !== $repetitions){
				return null;
			}
		}
		$scale = static fn(Item $item) : Item => (clone $item)->setCount($item->getCount() * $repetitions);
		return new ClassicCraft($recipe, $repetitions, array_map($scale, $ingredients), array_map($scale, $results));
	}

	/**
	 * @param list<ItemStack113> $items
	 * @return array<string, int>
	 */
	private static function wireCounts(array $items) : array{
		$counts = [];
		foreach($items as $item){
			if($item->id === 0){
				continue;
			}
			$key = ClassicCraft::key($item);
			$counts[$key] = ($counts[$key] ?? 0) + $item->count;
		}
		return $counts;
	}

	/**
	 * @param array<string, int> $actual
	 * @param array<string, int> $perCraft
	 */
	private static function iterations(array $actual, array $perCraft) : int{
		if(count($actual) !== count($perCraft)){
			return 0;
		}
		$repetitions = null;
		foreach(Utils::stringifyKeys($perCraft) as $key => $count){
			$amount = $actual[$key] ?? 0;
			$iterations = intdiv($amount, $count);
			if($amount % $count !== 0 || ($repetitions !== null && $repetitions !== $iterations)){
				return 0;
			}
			$repetitions = $iterations;
		}
		return $repetitions ?? 0;
	}
}
