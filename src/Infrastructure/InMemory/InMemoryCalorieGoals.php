<?php

declare(strict_types=1);

namespace App\Infrastructure\InMemory;

use App\Domain\CalorieGoal;
use App\Domain\CalorieGoals;

/** The goals in memory, for the application tests. */
final class InMemoryCalorieGoals implements CalorieGoals
{
    /** @var array<string, CalorieGoal> by the day they are from */
    private array $goals = [];

    public function all(): array
    {
        ksort($this->goals);

        return array_values($this->goals);
    }

    public function save(CalorieGoal $goal): void
    {
        $this->goals[$goal->from->asString()] = $goal;
    }
}
