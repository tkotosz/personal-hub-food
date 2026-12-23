<?php

declare(strict_types=1);

namespace App\Application\ListFoodDays;

use App\Application\ListFoodDays\Component\FindDays;
use App\Application\ListFoodDays\Data\FoodDayList;
use App\Application\ListFoodDays\Data\FoodDaysQuery;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case that only reads: what was eaten on each day. */
final readonly class ListFoodDays
{
    /** @return Pipeline<FoodDaysQuery, FoodDayList, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(FoodDaysQuery::class, 'Food days')->pipe(FindDays::class);
    }
}
