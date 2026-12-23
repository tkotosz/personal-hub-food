<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * A line of an order: a dish of a day (1: Monday, 7: Sunday), or a menu ordered for a whole week (no day). Prices are
 * forints. A line that takes something back has a negative quantity.
 */
final readonly class OrderLine
{
    public function __construct(
        public Week $week,
        public ?int $day,
        public string $code,
        public string $name,
        public int $unitPrice,
        public int $quantity,
    ) {
    }

    public function price(): int
    {
        return $this->unitPrice * $this->quantity;
    }
}
