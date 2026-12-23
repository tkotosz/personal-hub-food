<?php

declare(strict_types=1);

namespace App\Application\ListFoods\Data;

use App\Domain\Food;
use App\Domain\UsualMeal;

/** The foods found and every usual meal, both by name. `all` has every food, for the names of a usual meal's. */
final readonly class FoodTable
{
    /**
     * @param list<Food> $found
     * @param list<UsualMeal> $usualMeals
     * @param list<Food> $all
     */
    public function __construct(public array $found, public array $usualMeals, public array $all)
    {
    }
}
