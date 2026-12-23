<?php

declare(strict_types=1);

namespace App\Application\SaveGoal\Component;

use App\Application\SaveGoal\Data\GoalEntry;
use App\Application\Shared\Data\FoodDay;
use App\Application\Shared\FoodDays;
use App\Domain\CalorieGoal;
use App\Domain\CalorieGoals;
use App\Domain\InvalidValue;

/** Kept from today on, and today with it. The stores can be down: that throws. */
final readonly class KeepGoal
{
    public function __construct(private CalorieGoals $goals, private FoodDays $days)
    {
    }

    public function __invoke(GoalEntry $entry): FoodDay|InvalidValue
    {
        $today = $this->days->today();
        $goal = CalorieGoal::from($today, $entry->calories);
        if ($goal instanceof InvalidValue) {
            return $goal;
        }
        $this->goals->save($goal);

        return $this->days->of($today);
    }
}
