<?php

declare(strict_types=1);

namespace App\Domain;

use RuntimeException;

/** The goals the owner had, for good, so a day keeps the goal it had. It can be down: that throws. */
interface CalorieGoals
{
    /**
     * @return list<CalorieGoal> the first one first; until its day there was none
     * @throws RuntimeException the store is down
     */
    public function all(): array;

    /**
     * Keeps it, in place of another one from the same day.
     *
     * @throws RuntimeException the store is down
     */
    public function save(CalorieGoal $goal): void;
}
