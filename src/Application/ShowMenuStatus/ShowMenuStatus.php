<?php

declare(strict_types=1);

namespace App\Application\ShowMenuStatus;

use App\Application\ShowMenuStatus\Component\ReadStatus;
use App\Application\ShowMenuStatus\Data\MenuStatusQuery;
use App\Domain\MenuStatus;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case that only reads: how reading Teletál's menus goes. */
final readonly class ShowMenuStatus
{
    /** @return Pipeline<MenuStatusQuery, MenuStatus, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(MenuStatusQuery::class, 'Menu status')->pipe(ReadStatus::class);
    }
}
