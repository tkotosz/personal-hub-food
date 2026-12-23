<?php

declare(strict_types=1);

namespace App\Application\SaveFood;

use App\Application\SaveFood\Component\KeepFood;
use App\Application\SaveFood\Data\FoodEntry;
use App\Domain\Food;
use App\Domain\FoodNotFound;
use App\Domain\InvalidValue;
use App\Domain\NameTaken;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: a food comes into the table, or is corrected. Meals already told keep their values. */
final readonly class SaveFood
{
    /** @return Pipeline<FoodEntry, Food, FoodNotFound|NameTaken|InvalidValue|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(FoodEntry::class, 'Save food')->pipe(KeepFood::class);
    }
}
