<?php

declare(strict_types=1);

namespace App\Application\RemoveUsualMeal;

use App\Application\RemoveUsualMeal\Component\DropUsualMeal;
use App\Application\RemoveUsualMeal\Data\RemovedUsualMeal;
use App\Application\RemoveUsualMeal\Data\UsualMealToRemove;
use App\Domain\UsualMealNotFound;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: a usual meal is forgotten; its foods stay. */
final readonly class RemoveUsualMeal
{
    /** @return Pipeline<UsualMealToRemove, RemovedUsualMeal, UsualMealNotFound|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(UsualMealToRemove::class, 'Remove usual meal')->pipe(DropUsualMeal::class);
    }
}
