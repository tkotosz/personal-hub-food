<?php

declare(strict_types=1);

namespace App\Application\ListFoods\Component;

use App\Application\ListFoods\Data\FoodsQuery;
use App\Application\ListFoods\Data\FoodTable;
use App\Domain\Food;
use App\Domain\Foods;

/** The table is small: it is read whole. The store can be down: that throws. */
final readonly class FindFoods
{
    public function __construct(private Foods $foods)
    {
    }

    public function __invoke(FoodsQuery $query): FoodTable
    {
        $all = $this->foods->all();

        return new FoodTable(
            array_values(array_filter($all, static fn (Food $food): bool => $food->isFoundBy($query->words))),
            $this->foods->usualMeals(),
            $all,
        );
    }
}
