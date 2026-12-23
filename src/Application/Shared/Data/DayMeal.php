<?php

declare(strict_types=1);

namespace App\Application\Shared\Data;

use App\Domain\Meal;

/** A meal of a day: told by the owner, or what was ordered for it and nobody changed. */
final readonly class DayMeal
{
    public function __construct(public Meal $meal, public bool $ordered)
    {
    }
}
