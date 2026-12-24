<?php

declare(strict_types=1);

namespace App\Application\ListLunches\Data;

/** Some of the lunches found, the newest day first; `total` is how many were found. */
final readonly class Lunches
{
    /** @param list<Lunch> $some */
    public function __construct(public int $total, public array $some)
    {
    }
}
