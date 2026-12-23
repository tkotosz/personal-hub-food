<?php

declare(strict_types=1);

namespace App\Domain;

/** Foods often eaten together, under one name: "the usual breakfast". */
final readonly class UsualMeal
{
    /** @param non-empty-list<FoodAmount> $foods */
    public function __construct(public string $id, public string $name, public array $foods)
    {
    }
}
