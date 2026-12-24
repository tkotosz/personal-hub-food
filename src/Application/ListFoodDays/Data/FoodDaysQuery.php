<?php

declare(strict_types=1);

namespace App\Application\ListFoodDays\Data;

use App\Domain\Day;

/** The days from one to another, both included; today for one that is left out. */
final readonly class FoodDaysQuery
{
    public function __construct(public ?Day $from = null, public ?Day $through = null)
    {
    }
}
