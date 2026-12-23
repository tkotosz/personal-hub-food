<?php

declare(strict_types=1);

namespace App\Application\RemoveUsualMeal\Data;

/** The id of a usual meal. */
final readonly class UsualMealToRemove
{
    public function __construct(public string $id)
    {
    }
}
