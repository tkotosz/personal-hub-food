<?php

declare(strict_types=1);

namespace App\Application\SaveMeal\Component;

use App\Application\ListOrderedDays\Component\PutOnDays;
use App\Application\ListOrderedDays\Data\DayDish;
use App\Application\ListOrderedDays\Data\OrderedDaysQuery;
use App\Application\SaveMeal\Data\LineEntry;
use App\Application\SaveMeal\Data\MealEntry;
use App\Application\Shared\FoodDays;
use App\Domain\Day;
use App\Domain\DishNotOrdered;
use App\Domain\Food;
use App\Domain\FoodNotFound;
use App\Domain\Foods;
use App\Domain\FoodUnit;
use App\Domain\FoodValues;
use App\Domain\InvalidValue;
use App\Domain\Meal;
use App\Domain\MealKind;
use App\Domain\MealLine;
use App\Domain\UsualMeal;
use App\Domain\UsualMealNotFound;

/**
 * The meal with the values each line has now: a food corrected later does not change it. Of a day to come nothing can
 * be told. The stores can be down: that throws.
 */
final readonly class UnderstandLines
{
    private const float MOST = 10000;
    private const int MOST_LINES = 50;

    public function __construct(private Foods $foods, private PutOnDays $ordered, private FoodDays $days)
    {
    }

    public function __invoke(
        MealEntry $entry,
    ): Meal|FoodNotFound|UsualMealNotFound|DishNotOrdered|InvalidValue {
        if ($this->days->today()->isBefore($entry->day)) {
            return new InvalidValue('day');
        }
        $lines = $entry->add ? $this->known($entry)->lines ?? [] : [];
        foreach ($entry->lines as $line) {
            $understood = $this->line($line, $entry->day);
            if (!is_array($understood)) {
                return $understood;
            }
            $lines = [...$lines, ...$understood];
        }

        return count($lines) > self::MOST_LINES
            ? new InvalidValue('lines')
            : new Meal($entry->day, $entry->kind, $lines);
    }

    /** What more can be told to: what was told already, or the lunch as it was ordered, today's too. */
    private function known(MealEntry $entry): ?Meal
    {
        return $this->days->of($entry->day)->meal($entry->kind)->meal
            ?? ($entry->kind === MealKind::Lunch ? $this->days->orderedLunch($entry->day) : null);
    }

    /** @return list<MealLine>|FoodNotFound|UsualMealNotFound|DishNotOrdered|InvalidValue */
    private function line(
        LineEntry $line,
        Day $day,
    ): array|FoodNotFound|UsualMealNotFound|DishNotOrdered|InvalidValue {
        if ($line->amount !== null && ($line->amount <= 0 || $line->amount > self::MOST)) {
            return new InvalidValue('amount');
        }

        return match (true) {
            $line->foodId !== null => $this->food($line->foodId, $line->amount),
            $line->usualMealId !== null => $this->usualMeal($line->usualMealId, $line->amount ?? 1.0),
            $line->dishCode !== null => $this->dish($line->dishDay ?? $day, $line->dishCode, $line->amount ?? 1.0),
            default => self::once(trim($line->name), $line),
        };
    }

    /** @return list<MealLine>|FoodNotFound|InvalidValue */
    private function food(string $id, ?float $amount): array|FoodNotFound|InvalidValue
    {
        $food = $this->foods->find($id);
        if ($food === null) {
            return new FoodNotFound();
        }
        // one piece or one portion goes without saying, a number of grams does not
        $amount ??= $food->unit === FoodUnit::Gram ? null : 1.0;

        return $amount === null ? new InvalidValue('amount') : [self::ofFood($food, $amount)];
    }

    /** @return list<MealLine>|UsualMealNotFound */
    private function usualMeal(string $id, float $portions): array|UsualMealNotFound
    {
        $meal = array_find($this->foods->usualMeals(), static fn (UsualMeal $one): bool => $one->id === $id);
        if ($meal === null) {
            return new UsualMealNotFound();
        }
        $values = [];
        foreach ($meal->foods as $amount) {
            $food = $this->foods->find($amount->foodId);
            if ($food !== null) {
                $values[] = $food->amount($amount->amount * $portions);
            }
        }
        $all = FoodValues::sum($values);

        return [new MealLine($meal->name, $all, $portions, FoodUnit::Portion, usualMealId: $meal->id)];
    }

    /** @return list<MealLine>|DishNotOrdered */
    private function dish(Day $day, string $code, float $portions): array|DishNotOrdered
    {
        $ordered = ($this->ordered)(new OrderedDaysQuery($day, $day))->days[0] ?? null;
        $dish = array_find($ordered->dishes ?? [], static fn (DayDish $one): bool => $one->dish->key->code === $code);

        return $dish === null
            ? new DishNotOrdered()
            : [MealLine::ofDish($day, $code, $dish->name, $portions, $dish->dish->details?->values())];
    }

    /** @return list<MealLine>|InvalidValue */
    private static function once(string $name, LineEntry $line): array|InvalidValue
    {
        return match (true) {
            $name === '' || mb_strlen($name) > 200 => new InvalidValue('name'),
            $line->values?->arePossible() !== true => new InvalidValue('kcal'),
            default => [new MealLine($name, $line->values)],
        };
    }

    private static function ofFood(Food $food, float $amount): MealLine
    {
        return new MealLine($food->name, $food->amount($amount), $amount, $food->unit, $food->id);
    }
}
