<?php

declare(strict_types=1);

namespace App\Application\RemoveMeal;

use App\Application\RemoveMeal\Component\ForgetMeal;
use App\Application\RemoveMeal\Data\MealToRemove;
use App\Application\Shared\Data\FoodDay;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: what the owner told of a meal is forgotten: nobody told of it yet. */
final readonly class RemoveMeal
{
    /** @return Pipeline<MealToRemove, FoodDay, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(MealToRemove::class, 'Remove meal')->pipe(ForgetMeal::class);
    }
}
