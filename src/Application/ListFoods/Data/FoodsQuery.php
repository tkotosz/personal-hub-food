<?php

declare(strict_types=1);

namespace App\Application\ListFoods\Data;

/** The words a food's name must have; blank words find them all. */
final readonly class FoodsQuery
{
    public function __construct(public string $words = '')
    {
    }
}
