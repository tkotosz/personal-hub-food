<?php

declare(strict_types=1);

namespace App\Application\Shared\Data;

use App\Domain\Day;
use App\Domain\FoodValues;
use App\Domain\MealKind;
use App\Domain\MealLine;

/** What was eaten on a day. `missing` are the usual meals nobody told of yet: such a day is not one of eating little. */
final readonly class FoodDay
{
    /**
     * @param list<DayMeal> $meals in a day's order
     * @param list<MealKind> $missing
     * @param int $goal the calories the owner wanted to eat more (below zero: fewer) than they burn
     */
    public function __construct(
        public Day $day,
        public array $meals,
        public array $missing,
        public int $goal,
    ) {
    }

    /** The meal of this kind, if there is one. */
    public function meal(MealKind $kind): ?DayMeal
    {
        return array_find($this->meals, static fn (DayMeal $meal): bool => $meal->meal->kind === $kind);
    }

    /** All of it together. A sum of grams is null when a line's are not known; the calories are of the lines known. */
    public function values(): FoodValues
    {
        $lines = array_map(static fn (MealLine $line): ?FoodValues => $line->values, $this->lines());

        return new FoodValues(
            round(array_sum(array_map(static fn (?FoodValues $one): float => $one->kcal ?? 0.0, $lines)), 1),
            self::grams(array_map(static fn (?FoodValues $one): ?float => $one?->protein, $lines)),
            self::grams(array_map(static fn (?FoodValues $one): ?float => $one?->carbohydrate, $lines)),
            self::grams(array_map(static fn (?FoodValues $one): ?float => $one?->fat, $lines)),
        );
    }

    /** Whether the calories of everything eaten are known. */
    public function isComplete(): bool
    {
        return array_all($this->lines(), static fn (MealLine $line): bool => $line->values !== null);
    }

    /** @param list<?float> $grams */
    private static function grams(array $grams): ?float
    {
        return in_array(null, $grams, true) ? null : round(array_sum($grams), 1);
    }

    /** @return list<MealLine> */
    private function lines(): array
    {
        return array_merge(...array_map(static fn (DayMeal $meal): array => $meal->meal->lines, $this->meals));
    }
}
