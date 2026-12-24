<?php

declare(strict_types=1);

namespace App\Application\Shared;

use App\Application\ListOrderedDays\Component\PutOnDays;
use App\Application\ListOrderedDays\Data\DayDish;
use App\Application\ListOrderedDays\Data\OrderedDaysQuery;
use App\Application\Shared\Data\DayMeal;
use App\Application\Shared\Data\FoodDay;
use App\Domain\CalorieGoal;
use App\Domain\CalorieGoals;
use App\Domain\Day;
use App\Domain\DishKey;
use App\Domain\Meal;
use App\Domain\MealKind;
use App\Domain\MealLine;
use App\Domain\Meals;
use App\Domain\OrderedDish;
use App\Domain\Orders;
use App\Domain\Week;
use Psr\Clock\ClockInterface;

/**
 * What was eaten on some days. What Teletál brought for a day is that day's lunch, one portion of each dish: when the
 * owner says so, or by itself once the day is over and nothing else was told. The stores can be down: that throws.
 */
final readonly class FoodDays
{
    public function __construct(
        private Meals $meals,
        private Orders $orders,
        private PutOnDays $ordered,
        private CalorieGoals $goals,
        private ClockInterface $clock,
    ) {
    }

    public function today(): Day
    {
        return Day::inBudapest($this->clock->now());
    }

    public function of(Day $day): FoodDay
    {
        return $this->between($day, $day)[0];
    }

    /** The lunch as it was ordered for a day, whether it was eaten yet or not; null when nothing was. */
    public function orderedLunch(Day $day): ?Meal
    {
        $ordered = ($this->ordered)(new OrderedDaysQuery($day, $day))->days[0] ?? null;

        return $ordered === null ? null : self::lunch($day, $ordered->dishes);
    }

    /** @return non-empty-list<FoodDay> each day, the first one first */
    public function between(Day $from, Day $through): array
    {
        $told = [];
        foreach ($this->meals->between($from, $through) as $meal) {
            $told[$meal->day->asString()][$meal->kind->value] = $meal;
        }
        $dishes = $this->dishes($told, $from, $through);
        $ordered = [];
        foreach (($this->ordered)(new OrderedDaysQuery($from, $through))->days as $day) {
            $ordered[$day->day->asString()] = $day->dishes;
        }
        $goals = $this->goals->all();
        $today = $this->today();
        $days = [];
        $day = $from;
        do {
            $isToCome = $today->isBefore($day);
            $days[] = self::day(
                $day,
                $told[$day->asString()] ?? [],
                $day->isBefore($today) ? $ordered[$day->asString()] ?? [] : [],
                $dishes,
                $isToCome,
                self::goal($goals, $day),
            );
            $day = $day->plus(1);
        } while (!$through->isBefore($day));

        return $days;
    }

    /**
     * @param array<string, Meal> $told by kind
     * @param list<DayDish> $ordered
     * @param array<string, OrderedDish> $dishes
     */
    private static function day(
        Day $day,
        array $told,
        array $ordered,
        array $dishes,
        bool $isToCome,
        int $goal,
    ): FoodDay {
        $meals = [];
        foreach (MealKind::cases() as $kind) {
            if (isset($told[$kind->value])) {
                $meals[] = new DayMeal(self::withValues($told[$kind->value], $dishes), false);
            } elseif ($kind === MealKind::Lunch && $ordered !== []) {
                $meals[] = new DayMeal(self::lunch($day, $ordered), true);
            }
        }
        $kinds = array_map(static fn (DayMeal $meal): MealKind => $meal->meal->kind, $meals);

        return new FoodDay($day, $meals, $isToCome || self::isWhole($meals) ? [] : array_values(array_filter(
            MealKind::USUAL,
            static fn (MealKind $kind): bool => !in_array($kind, $kinds, true),
        )), $goal);
    }

    /** @param list<CalorieGoal> $goals the first one first */
    private static function goal(array $goals, Day $day): int
    {
        return array_find(
            array_reverse($goals),
            static fn (CalorieGoal $goal): bool => !$day->isBefore($goal->from),
        )->calories ?? 0;
    }

    /** @param non-empty-list<DayDish> $dishes */
    private static function lunch(Day $day, array $dishes): Meal
    {
        return new Meal($day, MealKind::Lunch, array_map(static fn (DayDish $dish): MealLine => MealLine::ofDish(
            $day,
            $dish->dish->key->code,
            $dish->name,
            1.0,
            $dish->dish->details?->values(),
        ), $dishes));
    }

    /**
     * Whether a menu for the whole day was eaten.
     *
     * @param list<DayMeal> $meals
     */
    private static function isWhole(array $meals): bool
    {
        return array_any($meals, static fn (DayMeal $meal): bool => array_any(
            $meal->meal->lines,
            static fn (MealLine $line): bool => $line->dishDay !== null && $line->dishCode !== null
                && DishKey::on($line->dishDay, $line->dishCode)->isForTheWholeDay(),
        ));
    }

    /** @param array<string, OrderedDish> $dishes */
    private static function withValues(Meal $meal, array $dishes): Meal
    {
        return new Meal($meal->day, $meal->kind, array_map(
            static fn (MealLine $line): MealLine => $line->dishDay === null || $line->dishCode === null
                ? $line
                : MealLine::ofDish(
                    $line->dishDay,
                    $line->dishCode,
                    $line->name,
                    $line->amount ?? 1.0,
                    ($dishes[DishKey::on($line->dishDay, $line->dishCode)->asString()] ?? null)?->details?->values(),
                ),
            $meal->lines,
        ));
    }

    /**
     * The dishes ordered that these meals may hold: a dish can be eaten on another day than it came.
     *
     * @param array<string, array<string, Meal>> $told
     * @return array<string, OrderedDish>
     */
    private function dishes(array $told, Day $from, Day $through): array
    {
        foreach ($told as $meals) {
            foreach ($meals as $meal) {
                foreach ($meal->lines as $line) {
                    $from = $line->dishDay?->isBefore($from) === true ? $line->dishDay : $from;
                    $through = $line->dishDay !== null && $through->isBefore($line->dishDay)
                        ? $line->dishDay
                        : $through;
                }
            }
        }
        $dishes = [];
        foreach ($told === [] ? [] : $this->orders->dishes(Week::of($from), Week::of($through)) as $dish) {
            $dishes[$dish->key->asString()] = $dish;
        }

        return $dishes;
    }
}
