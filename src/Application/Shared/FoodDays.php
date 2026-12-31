<?php

declare(strict_types=1);

namespace App\Application\Shared;

use App\Application\ListOrderedDays\Component\PutOnDays;
use App\Application\ListOrderedDays\Data\OrderedDaysQuery;
use App\Application\Shared\Data\FoodDay;
use App\Application\Shared\Data\WaitingDish;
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
 * What was eaten on some days: only what the owner told. A dish from Teletál waits until they say that they ate it, on
 * its day and the two after it, as Friday's may be for the weekend. The stores can be down: that throws.
 */
final readonly class FoodDays
{
    private const int DAYS_WAITING_AFTER = 2;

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

    /** @return non-empty-list<FoodDay> each day, the first one first */
    public function between(Day $from, Day $through): array
    {
        $today = $this->today();
        // a dish of these days may have been eaten later: no longer waiting then
        $told = [];
        $all = $this->meals->between($from->plus(-self::DAYS_WAITING_AFTER), self::later($through, $today));
        foreach ($all as $meal) {
            $told[$meal->day->asString()][$meal->kind->value] = $meal;
        }
        $dishes = $this->dishes($told, $from, $through);
        $waiting = $this->waiting($all, $from, $through);
        $goals = $this->goals->all();
        $days = [];
        $day = $from;
        do {
            $isToCome = $today->isBefore($day);
            $days[] = self::day(
                $day,
                $told[$day->asString()] ?? [],
                $isToCome ? [] : self::waitingOn($day, $waiting),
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
     * @param list<WaitingDish> $waiting
     * @param array<string, OrderedDish> $dishes
     */
    private static function day(
        Day $day,
        array $told,
        array $waiting,
        array $dishes,
        bool $isToCome,
        int $goal,
    ): FoodDay {
        $meals = [];
        foreach (MealKind::cases() as $kind) {
            if (isset($told[$kind->value])) {
                $meals[] = self::withValues($told[$kind->value], $dishes);
            }
        }
        $kinds = array_map(static fn (Meal $meal): MealKind => $meal->kind, $meals);

        return new FoodDay($day, $meals, $isToCome || self::isWhole($meals) ? [] : array_values(array_filter(
            MealKind::USUAL,
            static fn (MealKind $kind): bool => !in_array($kind, $kinds, true),
        )), $goal, $waiting);
    }

    private static function later(Day $one, Day $other): Day
    {
        return $one->isBefore($other) ? $other : $one;
    }

    /**
     * What was ordered for these days and the two before them, less what was eaten of it.
     *
     * @param list<Meal> $told
     * @return list<WaitingDish> the first day's first
     */
    private function waiting(array $told, Day $from, Day $through): array
    {
        $eaten = [];
        foreach ($told as $meal) {
            foreach ($meal->lines as $line) {
                if ($line->dishDay !== null && $line->dishCode !== null) {
                    $key = DishKey::on($line->dishDay, $line->dishCode)->asString();
                    $eaten[$key] = ($eaten[$key] ?? 0.0) + ($line->amount ?? 1.0);
                }
            }
        }
        $waiting = [];
        $query = new OrderedDaysQuery($from->plus(-self::DAYS_WAITING_AFTER), $through);
        foreach (($this->ordered)($query)->days as $day) {
            foreach ($day->dishes as $dish) {
                $portions = round($dish->quantity - ($eaten[$dish->dish->key->asString()] ?? 0.0), 2);
                if ($portions > 0) {
                    $waiting[] = new WaitingDish($day->day, $dish, $portions);
                }
            }
        }

        return $waiting;
    }

    /**
     * @param list<WaitingDish> $waiting
     * @return list<WaitingDish>
     */
    private static function waitingOn(Day $day, array $waiting): array
    {
        $first = $day->plus(-self::DAYS_WAITING_AFTER);

        return array_values(array_filter(
            $waiting,
            static fn (WaitingDish $dish): bool => !$dish->day->isBefore($first) && !$day->isBefore($dish->day),
        ));
    }

    /** @param list<CalorieGoal> $goals the first one first */
    private static function goal(array $goals, Day $day): int
    {
        return array_find(
            array_reverse($goals),
            static fn (CalorieGoal $goal): bool => !$day->isBefore($goal->from),
        )->calories ?? 0;
    }

    /**
     * Whether a menu for the whole day was eaten.
     *
     * @param list<Meal> $meals
     */
    private static function isWhole(array $meals): bool
    {
        return array_any($meals, static fn (Meal $meal): bool => array_any(
            $meal->lines,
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
