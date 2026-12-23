<?php

declare(strict_types=1);

namespace App\Application\RemoveMeal\Component;

use App\Application\RemoveMeal\Data\MealToRemove;
use App\Application\Shared\Data\FoodDay;
use App\Application\Shared\FoodDays;
use App\Domain\Meals;

/** One that was not told changes nothing. The stores can be down: that throws. */
final readonly class ForgetMeal
{
    public function __construct(private Meals $meals, private FoodDays $days)
    {
    }

    public function __invoke(MealToRemove $meal): FoodDay
    {
        $this->meals->remove($meal->day, $meal->kind);

        return $this->days->of($meal->day);
    }
}
