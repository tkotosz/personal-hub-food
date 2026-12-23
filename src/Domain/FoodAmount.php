<?php

declare(strict_types=1);

namespace App\Domain;

/** So much of a food: grams, pieces or portions, as the food is measured. */
final readonly class FoodAmount
{
    public function __construct(public string $foodId, public float $amount)
    {
    }
}
