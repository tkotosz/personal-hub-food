<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * How many calories more than they burn the owner wants to eat a day, from a day on: below zero to lose weight. At most
 * 500 either way, about half a kilogram a week.
 */
final readonly class CalorieGoal
{
    private const int MOST = 500;

    private function __construct(public Day $from, public int $calories)
    {
    }

    public static function from(Day $from, int $calories): self|InvalidValue
    {
        return abs($calories) <= self::MOST ? new self($from, $calories) : new InvalidValue('calories');
    }
}
