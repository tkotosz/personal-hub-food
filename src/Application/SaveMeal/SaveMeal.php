<?php

declare(strict_types=1);

namespace App\Application\SaveMeal;

use App\Application\SaveMeal\Component\KeepMeal;
use App\Application\SaveMeal\Component\UnderstandLines;
use App\Application\SaveMeal\Data\MealEntry;
use App\Application\Shared\Data\FoodDay;
use App\Domain\DishNotOrdered;
use App\Domain\FoodNotFound;
use App\Domain\InvalidValue;
use App\Domain\UsualMealNotFound;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: the owner tells what a meal was, or what else was eaten with it. */
final readonly class SaveMeal
{
    /** @return Pipeline<MealEntry, FoodDay, FoodNotFound|UsualMealNotFound|DishNotOrdered|InvalidValue|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(MealEntry::class, 'Save meal')
            ->pipe(UnderstandLines::class)
            ->pipe(KeepMeal::class);
    }
}
