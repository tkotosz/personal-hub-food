<?php

declare(strict_types=1);

namespace App\Application\SaveUsualMeal\Data;

use App\Domain\FoodAmount;

/** A usual meal as the owner tells it: a new one, or with its id one to change. */
final readonly class UsualMealEntry
{
    /** @param list<FoodAmount> $foods */
    public function __construct(public ?string $id, public string $name, public array $foods)
    {
    }
}
