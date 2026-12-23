<?php

declare(strict_types=1);

namespace App\Application\RemoveFood;

use App\Application\RemoveFood\Component\DropFood;
use App\Application\RemoveFood\Data\FoodToRemove;
use App\Application\RemoveFood\Data\RemovedFood;
use App\Domain\FoodInUse;
use App\Domain\FoodNotFound;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: a food leaves the table. Meals already told keep it. */
final readonly class RemoveFood
{
    /** @return Pipeline<FoodToRemove, RemovedFood, FoodNotFound|FoodInUse|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(FoodToRemove::class, 'Remove food')->pipe(DropFood::class);
    }
}
