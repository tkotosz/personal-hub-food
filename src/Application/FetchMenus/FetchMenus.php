<?php

declare(strict_types=1);

namespace App\Application\FetchMenus;

use App\Application\FetchMenus\Component\ReadMenusNow;
use App\Application\FetchMenus\Data\FetchNow;
use App\Application\FetchMenus\Data\MenusFetched;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: Teletál's menus read again, those new or changed kept. */
final readonly class FetchMenus
{
    /** @return Pipeline<FetchNow, MenusFetched, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(FetchNow::class, 'Fetch menus')->pipe(ReadMenusNow::class);
    }
}
