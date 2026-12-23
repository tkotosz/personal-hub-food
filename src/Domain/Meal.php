<?php

declare(strict_types=1);

namespace App\Domain;

/** A meal of a day as the owner told it. Without lines nothing was eaten. */
final readonly class Meal
{
    /** @param list<MealLine> $lines */
    public function __construct(public Day $day, public MealKind $kind, public array $lines)
    {
    }

    /** What all of it holds; null when that is not known of one line. */
    public function kcal(): ?float
    {
        $sum = 0.0;
        foreach ($this->lines as $line) {
            if ($line->values === null) {
                return null;
            }
            $sum += $line->values->kcal;
        }

        return round($sum, 1);
    }
}
