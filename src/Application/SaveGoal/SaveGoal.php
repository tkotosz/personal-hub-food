<?php

declare(strict_types=1);

namespace App\Application\SaveGoal;

use App\Application\SaveGoal\Component\KeepGoal;
use App\Application\SaveGoal\Data\GoalEntry;
use App\Application\Shared\Data\FoodDay;
use App\Domain\InvalidValue;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: the owner changes their goal; the days before keep the one they had. */
final readonly class SaveGoal
{
    /** @return Pipeline<GoalEntry, FoodDay, InvalidValue|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(GoalEntry::class, 'Save goal')->pipe(KeepGoal::class);
    }
}
