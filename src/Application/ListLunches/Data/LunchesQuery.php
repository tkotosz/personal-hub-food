<?php

declare(strict_types=1);

namespace App\Application\ListLunches\Data;

/** The words a lunch must have in its name or its courses' (blank words find them all), and which of those found. */
final readonly class LunchesQuery
{
    public function __construct(public string $words = '', public int $first = 50, public int $skip = 0)
    {
    }
}
