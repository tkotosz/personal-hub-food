<?php

declare(strict_types=1);

namespace App\Application\AskMenus;

use App\Application\AskMenus\Component\KeepWish;
use App\Application\AskMenus\Data\MenusWish;
use App\Domain\MenuStatus;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: a fetch of Teletál's menus asked for, which the worker then makes. */
final readonly class AskMenus
{
    /** @return Pipeline<MenusWish, MenuStatus, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(MenusWish::class, 'Ask menus')->pipe(KeepWish::class);
    }
}
