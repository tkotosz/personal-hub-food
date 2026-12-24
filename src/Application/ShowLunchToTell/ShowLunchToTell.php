<?php

declare(strict_types=1);

namespace App\Application\ShowLunchToTell;

use App\Application\ShowLunchToTell\Component\FindLunch;
use App\Application\ShowLunchToTell\Data\LunchToTell;
use App\Application\ShowLunchToTell\Data\LunchToTellQuery;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case that only reads: the lunch ordered for today, while nobody told whether it was eaten. */
final readonly class ShowLunchToTell
{
    /** @return Pipeline<LunchToTellQuery, LunchToTell, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(LunchToTellQuery::class, 'Lunch to tell')->pipe(FindLunch::class);
    }
}
