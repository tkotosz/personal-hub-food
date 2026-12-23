<?php

declare(strict_types=1);

namespace App\Application\ListOrderedDays\Data;

use App\Domain\Day;

/** What comes on a day. */
final readonly class OrderedDay
{
    /** @param non-empty-list<DayDish> $dishes */
    public function __construct(public Day $day, public array $dishes)
    {
    }

    /** Of all the portions; null when one dish's are not known. */
    public function kcal(): ?float
    {
        $sum = 0.0;
        foreach ($this->dishes as $dish) {
            $kcal = $dish->dish->details?->kcal();
            if ($kcal === null) {
                return null;
            }
            $sum += $kcal * $dish->quantity;
        }

        return round($sum, 1);
    }

    /** Forints, of all the portions. */
    public function price(): int
    {
        return array_sum(array_map(static fn (DayDish $dish): int => $dish->price, $this->dishes));
    }
}
