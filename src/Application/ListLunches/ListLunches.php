<?php

declare(strict_types=1);

namespace App\Application\ListLunches;

use App\Application\ListLunches\Component\FindLunches;
use App\Application\ListLunches\Data\Lunches;
use App\Application\ListLunches\Data\LunchesQuery;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case that only reads: every dish ever ordered, the newest day first, or those some words find. */
final readonly class ListLunches
{
    /** @return Pipeline<LunchesQuery, Lunches, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(LunchesQuery::class, 'Lunches')->pipe(FindLunches::class);
    }
}
