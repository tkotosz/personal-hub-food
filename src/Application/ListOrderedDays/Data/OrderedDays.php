<?php

declare(strict_types=1);

namespace App\Application\ListOrderedDays\Data;

/** The days with something ordered, the first one first. */
final readonly class OrderedDays
{
    /** @param list<OrderedDay> $days */
    public function __construct(public array $days)
    {
    }
}
