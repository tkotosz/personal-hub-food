<?php

declare(strict_types=1);

namespace App\Infrastructure\InMemory;

use App\Domain\Food;
use App\Domain\Foods;
use App\Domain\UsualMeal;
use App\Domain\Words;
use App\Infrastructure\Uuid7;
use DateTimeImmutable;

/** The table of foods in memory, for the application tests. */
final class InMemoryFoods implements Foods
{
    /** @var array<string, Food> by id */
    private array $foods = [];
    /** @var array<string, UsualMeal> by id */
    private array $usualMeals = [];

    public function newId(DateTimeImmutable $now): string
    {
        return Uuid7::at($now);
    }

    public function all(): array
    {
        $foods = array_values($this->foods);
        usort($foods, static fn (Food $a, Food $b): int => self::order($a->name, $a->id, $b->name, $b->id));

        return $foods;
    }

    public function find(string $id): ?Food
    {
        return $this->foods[$id] ?? null;
    }

    public function save(Food $food): void
    {
        $this->foods[$food->id] = $food;
    }

    public function remove(string $id): void
    {
        unset($this->foods[$id]);
    }

    public function usualMeals(): array
    {
        $meals = array_values($this->usualMeals);
        usort($meals, static fn (UsualMeal $a, UsualMeal $b): int => self::order($a->name, $a->id, $b->name, $b->id));

        return $meals;
    }

    public function saveUsualMeal(UsualMeal $meal): void
    {
        $this->usualMeals[$meal->id] = $meal;
    }

    public function removeUsualMeal(string $id): void
    {
        unset($this->usualMeals[$id]);
    }

    private static function order(string $name, string $id, string $otherName, string $otherId): int
    {
        return [Words::plain($name), $id] <=> [Words::plain($otherName), $otherId];
    }
}
