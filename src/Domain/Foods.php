<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;
use RuntimeException;

/** The owner's own table of foods, and the usual meals made of them. It can be down: that throws. */
interface Foods
{
    /** @return non-empty-string an id nothing has yet, for a food or a usual meal */
    public function newId(DateTimeImmutable $now): string;

    /**
     * Every food, by name.
     *
     * @return list<Food>
     * @throws RuntimeException the store is down
     */
    public function all(): array;

    /** @throws RuntimeException the store is down */
    public function find(string $id): ?Food;

    /**
     * Keeps it, in place of the one with its id.
     *
     * @throws RuntimeException the store is down
     */
    public function save(Food $food): void;

    /** @throws RuntimeException the store is down */
    public function remove(string $id): void;

    /**
     * Every usual meal, by name.
     *
     * @return list<UsualMeal>
     * @throws RuntimeException the store is down
     */
    public function usualMeals(): array;

    /**
     * Keeps it, in place of the one with its id.
     *
     * @throws RuntimeException the store is down
     */
    public function saveUsualMeal(UsualMeal $meal): void;

    /** @throws RuntimeException the store is down */
    public function removeUsualMeal(string $id): void;
}
