<?php

declare(strict_types=1);

namespace App\Application\RemoveUsualMeal\Component;

use App\Application\RemoveUsualMeal\Data\RemovedUsualMeal;
use App\Application\RemoveUsualMeal\Data\UsualMealToRemove;
use App\Domain\Foods;
use App\Domain\UsualMeal;
use App\Domain\UsualMealNotFound;

/** The store can be down: that throws. */
final readonly class DropUsualMeal
{
    public function __construct(private Foods $foods)
    {
    }

    public function __invoke(UsualMealToRemove $wanted): RemovedUsualMeal|UsualMealNotFound
    {
        $isIt = static fn (UsualMeal $meal): bool => $meal->id === $wanted->id;
        if (!array_any($this->foods->usualMeals(), $isIt)) {
            return new UsualMealNotFound();
        }
        $this->foods->removeUsualMeal($wanted->id);

        return new RemovedUsualMeal($wanted->id);
    }
}
