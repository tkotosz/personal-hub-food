<?php

declare(strict_types=1);

namespace App\Application\ListLunches\Data;

use App\Application\ListOrderedDays\Data\DayDish;
use App\Domain\Day;

/** A dish and the day it was ordered for. */
final readonly class Lunch
{
    public function __construct(public Day $day, public DayDish $dish)
    {
    }
}
