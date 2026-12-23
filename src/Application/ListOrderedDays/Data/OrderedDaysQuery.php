<?php

declare(strict_types=1);

namespace App\Application\ListOrderedDays\Data;

use App\Domain\Day;

/** The days from one to another, both included. */
final readonly class OrderedDaysQuery
{
    public function __construct(public Day $from, public Day $through)
    {
    }
}
