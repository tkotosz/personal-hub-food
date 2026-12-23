<?php

declare(strict_types=1);

namespace App\Application\SaveUsualMeal;

use App\Application\SaveUsualMeal\Component\KeepUsualMeal;
use App\Application\SaveUsualMeal\Data\UsualMealEntry;
use App\Domain\FoodNotFound;
use App\Domain\InvalidValue;
use App\Domain\NameTaken;
use App\Domain\UsualMeal;
use App\Domain\UsualMealNotFound;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: foods often eaten together get a name, or a usual meal is changed. */
final readonly class SaveUsualMeal
{
    /** @return Pipeline<UsualMealEntry, UsualMeal, FoodNotFound|UsualMealNotFound|NameTaken|InvalidValue|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(UsualMealEntry::class, 'Save usual meal')->pipe(KeepUsualMeal::class);
    }
}
