<?php

declare(strict_types=1);

namespace App\Application\ListFoodDays\Data;

use App\Application\Shared\Data\FoodDay;

/** Each of the days, the first one first. */
final readonly class FoodDayList
{
    /** @param non-empty-list<FoodDay> $days */
    public function __construct(public array $days)
    {
    }
}
