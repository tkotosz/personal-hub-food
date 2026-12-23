<?php

declare(strict_types=1);

namespace App\Domain;

use Turnout\Pipeline\DomainError;

/** The food is part of a usual meal, which would lose it. */
final readonly class FoodInUse implements DomainError
{
    public function __construct(public string $usualMeal)
    {
    }
}
