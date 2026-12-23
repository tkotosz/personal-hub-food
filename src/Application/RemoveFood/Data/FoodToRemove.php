<?php

declare(strict_types=1);

namespace App\Application\RemoveFood\Data;

/** The id of a food. */
final readonly class FoodToRemove
{
    public function __construct(public string $id)
    {
    }
}
