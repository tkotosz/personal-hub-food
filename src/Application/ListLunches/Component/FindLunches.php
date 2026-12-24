<?php

declare(strict_types=1);

namespace App\Application\ListLunches\Component;

use App\Application\ListLunches\Data\Lunch;
use App\Application\ListLunches\Data\Lunches;
use App\Application\ListLunches\Data\LunchesQuery;
use App\Application\ListOrderedDays\Component\PutOnDays;
use App\Application\ListOrderedDays\Data\DayDish;
use App\Application\ListOrderedDays\Data\OrderedDaysQuery;
use App\Domain\TeletalCourse;
use App\Domain\Week;
use App\Domain\Words;

/**
 * All the orders are read: some hundred lunches a year. A menu for the whole day is called the same every time, so its
 * courses are looked in too. The store can be down: that throws.
 */
final readonly class FindLunches
{
    public function __construct(private PutOnDays $ordered)
    {
    }

    public function __invoke(LunchesQuery $query): Lunches
    {
        $words = new Words($query->words);
        $ever = new OrderedDaysQuery(new Week(2000, 1)->day(1), new Week(2099, 52)->day(7));
        $found = [];
        foreach (array_reverse(($this->ordered)($ever)->days) as $day) {
            foreach ($day->dishes as $dish) {
                if ($words->areIn(self::names($dish))) {
                    $found[] = new Lunch($day->day, $dish);
                }
            }
        }

        return new Lunches(count($found), array_slice($found, $query->skip, $query->first));
    }

    /** @return list<string> */
    private static function names(DayDish $dish): array
    {
        $courses = $dish->dish->details->courses ?? [];

        return [
            $dish->name,
            $dish->menu ?? '',
            ...array_map(static fn (TeletalCourse $course): string => $course->name, $courses),
        ];
    }
}
