<?php

declare(strict_types=1);

namespace App\Infrastructure\InMemory;

use App\Domain\Day;
use App\Domain\Meal;
use App\Domain\MealKind;
use App\Domain\MealLine;
use App\Domain\Meals;

/** The meals in memory, for the application tests. */
final class InMemoryMeals implements Meals
{
    /** @var array<string, Meal> by day and kind */
    private array $meals = [];

    public function between(Day $from, Day $through): array
    {
        $meals = array_values(array_filter(
            $this->meals,
            static fn (Meal $meal): bool => !$meal->day->isBefore($from) && !$through->isBefore($meal->day),
        ));
        $place = static fn (Meal $meal): int => (int) array_search($meal->kind, MealKind::cases(), true);
        usort($meals, static fn (Meal $a, Meal $b): int => [$a->day->asString(), $place($a)]
            <=> [$b->day->asString(), $place($b)]);

        return $meals;
    }

    public function save(Meal $meal): void
    {
        $this->meals[self::key($meal->day, $meal->kind)] = new Meal($meal->day, $meal->kind, array_map(
            static fn (MealLine $line): MealLine => $line->dishDay === null || $line->dishCode === null
                ? $line
                : MealLine::ofDish($line->dishDay, $line->dishCode, $line->name, $line->amount ?? 1.0, null),
            $meal->lines,
        ));
    }

    public function remove(Day $day, MealKind $kind): void
    {
        unset($this->meals[self::key($day, $kind)]);
    }

    private static function key(Day $day, MealKind $kind): string
    {
        return "{$day->asString()} $kind->value";
    }
}
