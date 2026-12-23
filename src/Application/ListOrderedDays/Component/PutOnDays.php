<?php

declare(strict_types=1);

namespace App\Application\ListOrderedDays\Component;

use App\Application\ListOrderedDays\Data\DayDish;
use App\Application\ListOrderedDays\Data\OrderedDay;
use App\Application\ListOrderedDays\Data\OrderedDays;
use App\Application\ListOrderedDays\Data\OrderedDaysQuery;
use App\Domain\Day;
use App\Domain\DishKey;
use App\Domain\OrderedDish;
use App\Domain\OrderLine;
use App\Domain\Orders;
use App\Domain\TeletalCourse;
use App\Domain\Week;

/**
 * A day is the sum of all the orders of its week: a line that takes something back is one more line. A menu for the
 * whole week comes on the weekdays Teletál has a dish for; when it has none at all, on all five. The store can be
 * down: that throws.
 */
final readonly class PutOnDays
{
    public function __construct(private Orders $orders)
    {
    }

    public function __invoke(OrderedDaysQuery $query): OrderedDays
    {
        $from = Week::of($query->from);
        $through = Week::of($query->through);
        $dishes = [];
        foreach ($this->orders->dishes($from, $through) as $dish) {
            $dishes[$dish->key->asString()] = $dish;
        }
        $lines = [];
        foreach ($this->orders->lines($from, $through) as $line) {
            // together: the lines of a code in a week, those of the whole week too
            $lines[$line->week->asString()][$line->code][] = $line;
        }
        ksort($lines);
        $days = [];
        foreach ($lines as $ofWeek) {
            foreach ($ofWeek as $ofCode) {
                foreach (self::ofCode($ofCode, $dishes) as $day => $dish) {
                    $days[$day][] = $dish;
                }
            }
        }
        ksort($days);

        return new OrderedDays(array_values(array_filter(array_map(
            static fn (array $dishes): OrderedDay => new OrderedDay(
                $dishes[0]->dish->key->week->day($dishes[0]->dish->key->day),
                $dishes,
            ),
            $days,
        ), static fn (OrderedDay $day): bool => self::isAsked($day->day, $query))));
    }

    /**
     * What the lines of one code in one week bring, by day.
     *
     * @param non-empty-list<OrderLine> $lines
     * @param array<string, OrderedDish> $dishes
     * @return array<string, DayDish>
     */
    private static function ofCode(array $lines, array $dishes): array
    {
        $ofWeek = array_values(array_filter($lines, static fn (OrderLine $line): bool => $line->day === null));
        $spread = $ofWeek === [] ? [] : self::weekdays($ofWeek[0], $dishes);
        $byDay = [];
        foreach ($lines as $line) {
            foreach ($line->day === null ? $spread : [$line->day] as $day) {
                $byDay[$day][] = $line;
            }
        }
        $found = [];
        foreach ($byDay as $day => $ofDay) {
            $quantity = array_sum(array_map(static fn (OrderLine $line): int => $line->quantity, $ofDay));
            if ($quantity <= 0) {
                continue; // taken back
            }
            $price = array_sum(array_map(
                static fn (OrderLine $line): float => $line->price() / ($line->day === null ? count($spread) : 1),
                $ofDay,
            ));
            $key = new DishKey($ofDay[0]->week, $day, $ofDay[0]->code);
            $dish = $dishes[$key->asString()] ?? new OrderedDish($key);
            $menu = $ofDay[0]->day === null ? $ofDay[0]->name : null;
            $found[$key->week->day($day)->asString()] = new DayDish(
                $dish,
                $menu === null ? $ofDay[0]->name : self::name($dish) ?? $menu,
                $menu,
                $quantity,
                (int) round($price),
            );
        }

        return $found;
    }

    /**
     * @param array<string, OrderedDish> $dishes
     * @return non-empty-list<int>
     */
    private static function weekdays(OrderLine $line, array $dishes): array
    {
        $with = array_values(array_filter(DishKey::WEEKDAYS, static function (int $day) use ($line, $dishes): bool {
            return ($dishes[new DishKey($line->week, $day, $line->code)->asString()] ?? null)?->exists !== false;
        }));

        return $with === [] ? DishKey::WEEKDAYS : $with;
    }

    /** What a menu for the week brings on a day is called by its courses. */
    private static function name(OrderedDish $dish): ?string
    {
        $courses = $dish->details->courses ?? [];

        return $courses === []
            ? null
            : implode(', ', array_map(static fn (TeletalCourse $course): string => $course->name, $courses));
    }

    private static function isAsked(Day $day, OrderedDaysQuery $query): bool
    {
        return !$day->isBefore($query->from) && !$query->through->isBefore($day);
    }
}
