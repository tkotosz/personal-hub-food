<?php

declare(strict_types=1);

namespace App\Application\RemoveUsualMeal\Data;

/** The usual meal that is gone. */
final readonly class RemovedUsualMeal
{
    public function __construct(public string $id)
    {
    }
}
