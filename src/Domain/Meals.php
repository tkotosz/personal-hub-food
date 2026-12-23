<?php

declare(strict_types=1);

namespace App\Domain;

use RuntimeException;

/** The meals the owner told, for good. It can be down: that throws. */
interface Meals
{
    /**
     * The meals of these days, both included, by day and in a day's order. A dish that was ordered has no values here.
     *
     * @return list<Meal>
     * @throws RuntimeException the store is down
     */
    public function between(Day $from, Day $through): array;

    /**
     * Keeps it, in place of what was told of the same meal before.
     *
     * @throws RuntimeException the store is down
     */
    public function save(Meal $meal): void;

    /** @throws RuntimeException the store is down */
    public function remove(Day $day, MealKind $kind): void;
}
