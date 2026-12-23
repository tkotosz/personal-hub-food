<?php

declare(strict_types=1);

namespace App\Application\RemoveFood\Component;

use App\Application\RemoveFood\Data\FoodToRemove;
use App\Application\RemoveFood\Data\RemovedFood;
use App\Domain\FoodAmount;
use App\Domain\FoodInUse;
use App\Domain\FoodNotFound;
use App\Domain\Foods;
use App\Domain\UsualMeal;

/** The store can be down: that throws. */
final readonly class DropFood
{
    public function __construct(private Foods $foods)
    {
    }

    public function __invoke(FoodToRemove $food): RemovedFood|FoodNotFound|FoodInUse
    {
        if ($this->foods->find($food->id) === null) {
            return new FoodNotFound();
        }
        $with = array_find($this->foods->usualMeals(), static fn (UsualMeal $meal): bool => array_any(
            $meal->foods,
            static fn (FoodAmount $amount): bool => $amount->foodId === $food->id,
        ));
        if ($with !== null) {
            return new FoodInUse($with->name);
        }
        $this->foods->remove($food->id);

        return new RemovedFood($food->id);
    }
}
