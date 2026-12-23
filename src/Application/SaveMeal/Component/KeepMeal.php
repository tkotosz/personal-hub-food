<?php

declare(strict_types=1);

namespace App\Application\SaveMeal\Component;

use App\Application\Shared\Data\FoodDay;
use App\Application\Shared\FoodDays;
use App\Domain\Meal;
use App\Domain\Meals;

/** The meal is kept, and its day given as it is then. The stores can be down: that throws. */
final readonly class KeepMeal
{
    public function __construct(private Meals $meals, private FoodDays $days)
    {
    }

    public function __invoke(Meal $meal): FoodDay
    {
        $this->meals->save($meal);

        return $this->days->of($meal->day);
    }
}
