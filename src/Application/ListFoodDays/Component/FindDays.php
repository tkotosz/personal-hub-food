<?php

declare(strict_types=1);

namespace App\Application\ListFoodDays\Component;

use App\Application\ListFoodDays\Data\FoodDayList;
use App\Application\ListFoodDays\Data\FoodDaysQuery;
use App\Application\Shared\FoodDays;

/** The stores can be down: that throws. */
final readonly class FindDays
{
    public function __construct(private FoodDays $days)
    {
    }

    public function __invoke(FoodDaysQuery $query): FoodDayList
    {
        $today = $this->days->today();

        return new FoodDayList($this->days->between($query->from ?? $today, $query->through ?? $today));
    }
}
