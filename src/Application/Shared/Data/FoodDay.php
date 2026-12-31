<?php

declare(strict_types=1);

namespace App\Application\Shared\Data;

use App\Domain\Day;
use App\Domain\FoodValues;
use App\Domain\Meal;
use App\Domain\MealKind;
use App\Domain\MealLine;

/** What was eaten on a day. `missing` are the usual meals nobody told of yet: such a day is not one of eating little. */
final readonly class FoodDay
{
    /**
     * @param list<Meal> $meals in a day's order
     * @param list<MealKind> $missing
     * @param int $goal the calories the owner wanted to eat more (below zero: fewer) than they burn
     * @param list<WaitingDish> $waiting what was ordered for the day or the two before it and is not eaten yet
     */
    public function __construct(
        public Day $day,
        public array $meals,
        public array $missing,
        public int $goal,
        public array $waiting,
    ) {
    }

    /** The meal of this kind, if there is one. */
    public function meal(MealKind $kind): ?Meal
    {
        return array_find($this->meals, static fn (Meal $meal): bool => $meal->kind === $kind);
    }

    /** All of it together. A sum of grams is null when a line's are not known; the calories are of the lines known. */
    public function values(): FoodValues
    {
        return FoodValues::sum(array_map(static fn (MealLine $line): ?FoodValues => $line->values, $this->lines()));
    }

    /** Whether the calories of everything eaten are known. */
    public function isComplete(): bool
    {
        return array_all($this->lines(), static fn (MealLine $line): bool => $line->values !== null);
    }

    /** @return list<MealLine> */
    private function lines(): array
    {
        return array_merge(...array_map(static fn (Meal $meal): array => $meal->lines, $this->meals));
    }
}
