<?php

declare(strict_types=1);

namespace App\Application\RemoveFood\Data;

/** The food that is gone. */
final readonly class RemovedFood
{
    public function __construct(public string $id)
    {
    }
}
