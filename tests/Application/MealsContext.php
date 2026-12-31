<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ListFoodDays\Data\FoodDayList;
use App\Application\ListFoodDays\Data\FoodDaysQuery;
use App\Application\ListFoodDays\ListFoodDays;
use App\Application\ListFoods\Data\FoodsQuery;
use App\Application\ListFoods\Data\FoodTable;
use App\Application\ListFoods\ListFoods;
use App\Application\ListOrderedDays\Data\DayDish;
use App\Application\ListOrderedDays\Data\OrderedDay;
use App\Application\RemoveMeal\Data\MealToRemove;
use App\Application\RemoveMeal\RemoveMeal;
use App\Application\SaveMeal\Data\LineEntry;
use App\Application\SaveMeal\Data\MealEntry;
use App\Application\SaveMeal\SaveMeal;
use App\Application\Shared\Data\FoodDay;
use App\Application\Shared\Data\WaitingDish;
use App\Application\ShowLunchToTell\Data\LunchToTell;
use App\Application\ShowLunchToTell\Data\LunchToTellQuery;
use App\Application\ShowLunchToTell\ShowLunchToTell;
use App\Domain\DishNotOrdered;
use App\Domain\Food;
use App\Domain\FoodNotFound;
use App\Domain\FoodValues;
use App\Domain\InvalidValue;
use App\Domain\Meal;
use App\Domain\MealKind;
use App\Domain\MealLine;
use App\Domain\UsualMeal;
use App\Domain\UsualMealNotFound;
use App\Tests\Support\Made;
use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of features/save_meal.feature: SaveMeal, RemoveMeal, ListFoodDays. The foods are FoodsContext's. */
final class MealsContext implements Context
{
    private ?object $told = null;
    private ?FoodDay $day = null;

    public function __construct(private readonly Pipelines $pipelines)
    {
    }

    #[When('/^I say that (\w+) on "([^"]+)" was the usual "([^"]+)"(?:, (\d+) (\w+))?$/')]
    public function wasUsual(string $kind, string $day, string $usual, string $amount = '', string $food = ''): void
    {
        $meal = array_find($this->table()->usualMeals, static fn (UsualMeal $one): bool => $one->name === $usual);
        $this->tell($kind, $day, [
            new LineEntry(usualMealId: $meal->id ?? 'none'),
            ...($food === '' ? [] : [$this->food($amount, $food)]),
        ]);
    }

    #[When('/^I say that (\w+) on "([^"]+)" was (\d+) of the usual "([^"]+)"$/')]
    public function wasPortionsOfUsual(string $kind, string $day, string $portions, string $usual): void
    {
        $meal = array_find($this->table()->usualMeals, static fn (UsualMeal $one): bool => $one->name === $usual);
        $this->tell($kind, $day, [new LineEntry((float) $portions, usualMealId: $meal->id ?? 'none')]);
    }

    #[When('/^I say that (\w+) on "([^"]+)" was "([^"]+)" with (\d+) kcal$/')]
    public function wasOnce(string $kind, string $day, string $name, string $kcal): void
    {
        $this->tell($kind, $day, [new LineEntry(name: $name, values: new FoodValues((float) $kcal))]);
    }

    #[When('/^I say that (\w+) on "([^"]+)" was (\d+) (\w+)$/')]
    public function wasFood(string $kind, string $day, string $amount, string $food): void
    {
        $this->tell($kind, $day, [$this->food($amount, $food)]);
    }

    #[When('/^I say that (\w+) on "([^"]+)" was a food nobody knows$/')]
    public function wasUnknown(string $kind, string $day): void
    {
        $this->tell($kind, $day, [new LineEntry(foodId: 'none')]);
    }

    #[When('/^I say that (\w+) on "([^"]+)" was ([\d.]+) of the dish (\w+)(?: of "([^"]+)")?$/')]
    public function wasDish(string $kind, string $day, string $portions, string $code, string $of = ''): void
    {
        $this->tell($kind, $day, [new LineEntry(
            (float) $portions,
            dishCode: $code,
            dishDay: $of === '' ? null : Made::day($of),
        )]);
    }

    #[When('/^I add (\d+) (\w+) to the (\w+) on "([^"]+)"$/')]
    public function add(string $amount, string $food, string $kind, string $day): void
    {
        $this->tell($kind, $day, [$this->food($amount, $food)], true);
        Assert::isInstanceOf($this->told, FoodDay::class);
    }

    #[When('/^I add (\d+) of the dish (\w+)(?: of "([^"]+)")? to the (\w+) on "([^"]+)"$/')]
    public function addDish(string $portions, string $code, string $of, string $kind, string $day): void
    {
        $this->tell($kind, $day, [new LineEntry(
            (float) $portions,
            dishCode: $code,
            dishDay: $of === '' ? null : Made::day($of),
        )], true);
        Assert::isInstanceOf($this->told, FoodDay::class);
    }

    #[When('/^I say that nothing was eaten for (\w+) on "([^"]+)"$/')]
    public function wasNothing(string $kind, string $day): void
    {
        $this->tell($kind, $day, []);
    }

    #[When('/^I take back what I said of the (\w+) on "([^"]+)"$/')]
    public function takeBack(string $kind, string $day): void
    {
        $meal = new MealToRemove(Made::day($day), MealKind::from($kind));
        Assert::isInstanceOf($this->pipelines->run(RemoveMeal::class, $meal), FoodDay::class);
    }

    #[Then('the food days from :from through :through are:')]
    public function daysAre(string $from, string $through, TableNode $expected): void
    {
        $days = $this->pipelines->run(ListFoodDays::class, new FoodDaysQuery(Made::day($from), Made::day($through)));
        Assert::isInstanceOf($days, FoodDayList::class);
        $this->day = $days->days[0];
        Assert::same(array_map(static fn (FoodDay $day): array => [
            'day' => $day->day->asString(),
            'meals' => implode('; ', array_map(self::meal(...), $day->meals)),
            'kcal' => (string) $day->values()->kcal,
            'missing' => implode(', ', array_map(static fn (MealKind $kind): string => $kind->value, $day->missing)),
        ], $days->days), $expected->getHash());
    }

    #[Then('these dishes wait from :from through :through:')]
    public function areWaiting(string $from, string $through, TableNode $expected): void
    {
        $days = $this->pipelines->run(ListFoodDays::class, new FoodDaysQuery(Made::day($from), Made::day($through)));
        Assert::isInstanceOf($days, FoodDayList::class);
        Assert::same(array_map(static fn (FoodDay $day): array => [
            'day' => $day->day->asString(),
            'waiting' => implode('; ', array_map(
                static fn (WaitingDish $one): string => "$one->portions {$one->dish->name} of {$one->day->asString()}",
                $day->waiting,
            )),
        ], $days->days), $expected->getHash());
    }

    #[Then('/^today "([^"]+)" (?:is|are) missing$/')]
    public function isMissingToday(string $meals): void
    {
        $days = $this->pipelines->run(ListFoodDays::class, new FoodDaysQuery());
        Assert::isInstanceOf($days, FoodDayList::class);
        Assert::count($days->days, 1);
        Assert::same(implode(', ', array_map(
            static fn (MealKind $kind): string => $kind->value,
            $days->days[0]->missing,
        )), $meals);
    }

    #[Then('the lunch to tell of is :dishes')]
    public function lunchToTellIs(string $dishes): void
    {
        Assert::same(implode(', ', array_map(
            static fn (DayDish $dish): string => $dish->name,
            $this->lunchToTell()->dishes ?? [],
        )), $dishes);
    }

    #[Then('there is no lunch to tell of')]
    public function isNoLunchToTell(): void
    {
        Assert::null($this->lunchToTell());
    }

    private function lunchToTell(): ?OrderedDay
    {
        $lunch = $this->pipelines->run(ShowLunchToTell::class, new LunchToTellQuery());
        Assert::isInstanceOf($lunch, LunchToTell::class);

        return $lunch->ordered;
    }

    #[Then('the calories of that day are not all known')]
    public function areNotAllKnown(): void
    {
        Assert::false($this->day?->isComplete());
        Assert::null($this->day->meals[0]->kcal());
    }

    #[Then('/^it is refused: (day|amount|kcal)$/')]
    public function isInvalid(string $what): void
    {
        Assert::eq($this->told, new InvalidValue($what));
    }

    #[Then('/^it is refused: (no such food|no such usual meal|not ordered)$/')]
    public function isRefused(string $why): void
    {
        Assert::isInstanceOf($this->told, match ($why) {
            'no such food' => FoodNotFound::class,
            'no such usual meal' => UsualMealNotFound::class,
            default => DishNotOrdered::class,
        });
    }

    private static function meal(Meal $meal): string
    {
        return "{$meal->kind->value}: " . (implode(' + ', array_map(
            static fn (MealLine $line): string => "$line->name " . ($line->values->kcal ?? '?'),
            $meal->lines,
        )) ?: 'nothing');
    }

    /** @param list<LineEntry> $lines */
    private function tell(string $kind, string $day, array $lines, bool $add = false): void
    {
        $this->told = $this->pipelines->run(
            SaveMeal::class,
            new MealEntry(Made::day($day), MealKind::from($kind), $lines, $add),
        );
    }

    private function food(string $amount, string $name): LineEntry
    {
        $food = array_find($this->table()->all, static fn (Food $one): bool => $one->name === $name);

        return new LineEntry((float) $amount, $food->id ?? 'none');
    }

    private function table(): FoodTable
    {
        $table = $this->pipelines->run(ListFoods::class, new FoodsQuery());
        Assert::isInstanceOf($table, FoodTable::class);

        return $table;
    }
}
