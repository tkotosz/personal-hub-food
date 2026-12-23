<?php

declare(strict_types=1);

namespace App\Application\SaveGoal\Data;

/** So many calories a day more (below zero: fewer) than the owner burns, from today on. */
final readonly class GoalEntry
{
    public function __construct(public int $calories)
    {
    }
}
