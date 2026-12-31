<?php

declare(strict_types=1);

namespace App\Application\Shared\Data;

use App\Application\ListOrderedDays\Data\DayDish;
use App\Domain\Day;

/** A dish that came on a day, and how many portions of it nobody ate yet. */
final readonly class WaitingDish
{
    public function __construct(public Day $day, public DayDish $dish, public float $portions)
    {
    }
}
