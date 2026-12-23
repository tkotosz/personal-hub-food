<?php

declare(strict_types=1);

namespace App\Application\RemoveMeal\Data;

use App\Domain\Day;
use App\Domain\MealKind;

/** One meal of a day. */
final readonly class MealToRemove
{
    public function __construct(public Day $day, public MealKind $kind)
    {
    }
}
