<?php

declare(strict_types=1);

namespace App\Application\ListOrderedDays;

use App\Application\ListOrderedDays\Component\PutOnDays;
use App\Application\ListOrderedDays\Data\OrderedDays;
use App\Application\ListOrderedDays\Data\OrderedDaysQuery;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case that only reads: what was ordered for each day, with everything known of it. */
final readonly class ListOrderedDays
{
    /** @return Pipeline<OrderedDaysQuery, OrderedDays, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(OrderedDaysQuery::class, 'Ordered days')->pipe(PutOnDays::class);
    }
}
