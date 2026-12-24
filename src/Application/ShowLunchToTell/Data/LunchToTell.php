<?php

declare(strict_types=1);

namespace App\Application\ShowLunchToTell\Data;

use App\Application\ListOrderedDays\Data\OrderedDay;

/** What was ordered for today; null when nothing was, or when the owner told of the lunch already. */
final readonly class LunchToTell
{
    public function __construct(public ?OrderedDay $ordered)
    {
    }
}
