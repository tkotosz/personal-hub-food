<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\CalorieGoal;
use App\Domain\Day;
use App\Domain\DishKey;
use App\Domain\OrderLine;
use App\Domain\Week;
use LogicException;

/** Valid values for the tests, made up. */
final readonly class Made
{
    public static function day(string $day): Day
    {
        $made = Day::from($day);

        return $made instanceof Day ? $made : throw new LogicException("$day is no day");
    }

    public static function goal(string $from, int $calories): CalorieGoal
    {
        $made = CalorieGoal::from(self::day($from), $calories);

        return $made instanceof CalorieGoal ? $made : throw new LogicException("$calories is no goal");
    }

    public static function week(string $week): Week
    {
        return Week::parse($week) ?? throw new LogicException("$week is no week");
    }

    public static function dish(string $week, int $day, string $code): DishKey
    {
        return new DishKey(self::week($week), $day, $code);
    }

    public static function line(
        string $week,
        ?int $day,
        string $code,
        string $name,
        int $price,
        int $quantity = 1,
    ): OrderLine {
        return new OrderLine(self::week($week), $day, $code, $name, $price, $quantity);
    }
}
