<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Domain\FoodUnit;
use App\Domain\FoodValues;
use App\Domain\Meal;
use App\Domain\MealKind;
use App\Domain\MealLine;
use App\Domain\Meals;
use App\Infrastructure\InMemory\InMemoryMeals;
use App\Infrastructure\Postgres\PostgresMeals;
use App\Infrastructure\Postgres\Rows;
use App\Tests\Support\Made;
use App\Tests\Support\PostgresSchema;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** A contract test: the meals in memory and in PostgreSQL. */
final class MealsTest extends TestCase
{
    private static ?PostgresSchema $schema = null;

    protected function tearDown(): void
    {
        self::$schema?->drop();
        self::$schema = null;
    }

    /** @return iterable<string, array{Closure(): Meals}> */
    public static function adapters(): iterable
    {
        yield 'in memory' => [static fn (): Meals => new InMemoryMeals()];
        yield 'PostgreSQL' => [static function (): Meals {
            self::$schema = PostgresSchema::create();

            return new PostgresMeals(new Rows(self::$schema->pdo));
        }];
    }

    /** @param Closure(): Meals $adapter */
    #[DataProvider('adapters')]
    public function testMealsAreKeptInADaysOrderChangedAndRemoved(Closure $adapter): void
    {
        $meals = $adapter();
        [$monday, $tuesday] = [Made::day('2026-12-14'), Made::day('2026-12-15')];
        $values = new FoodValues(500.5, 20, null, 1.5);
        $snack = new Meal($monday, MealKind::Snack, [new MealLine('Nuts "salted"', new FoodValues(180))]);
        $dinner = new Meal($monday, MealKind::Dinner, []);
        $breakfast = new Meal($monday, MealKind::Breakfast, [
            new MealLine('Oatmeal', $values, 60, FoodUnit::Gram, 'an-id'),
            new MealLine('Porridge', $values, 2, FoodUnit::Portion, usualMealId: 'a-usual-one'),
        ]);
        $lunch = new Meal($tuesday, MealKind::Lunch, [MealLine::ofDish($monday, 'A1', 'Pea soup', 0.5, $values)]);
        foreach ([$lunch, $snack, $dinner, $breakfast] as $meal) {
            $meals->save($meal);
        }

        // the values of a dish are not kept here
        $kept = new Meal($tuesday, MealKind::Lunch, [MealLine::ofDish($monday, 'A1', 'Pea soup', 0.5, null)]);
        self::assertEquals([$breakfast, $dinner, $snack, $kept], $meals->between($monday, $tuesday));
        self::assertEquals([$kept], $meals->between($tuesday, $tuesday));

        $more = new Meal($monday, MealKind::Snack, [...$snack->lines, new MealLine('Apple', new FoodValues(52))]);
        $meals->save($more);
        $meals->remove($monday, MealKind::Dinner);
        $meals->remove($tuesday, MealKind::Dinner);
        self::assertEquals([$breakfast, $more], $meals->between($monday, $monday));
    }
}
