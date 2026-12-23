<?php

declare(strict_types=1);

namespace App\Application\ListFoods;

use App\Application\ListFoods\Component\FindFoods;
use App\Application\ListFoods\Data\FoodsQuery;
use App\Application\ListFoods\Data\FoodTable;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case that only reads: the foods some words find, and the usual meals. */
final readonly class ListFoods
{
    /** @return Pipeline<FoodsQuery, FoodTable, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(FoodsQuery::class, 'Foods')->pipe(FindFoods::class);
    }
}
