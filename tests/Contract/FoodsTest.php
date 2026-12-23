<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Domain\Food;
use App\Domain\FoodAmount;
use App\Domain\Foods;
use App\Domain\FoodUnit;
use App\Domain\FoodValues;
use App\Domain\UsualMeal;
use App\Infrastructure\InMemory\InMemoryFoods;
use App\Infrastructure\Postgres\PostgresFoods;
use App\Infrastructure\Postgres\Rows;
use App\Tests\Support\PostgresSchema;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Safe\DateTimeImmutable;

/** A contract test: the table of foods in memory and in PostgreSQL. */
final class FoodsTest extends TestCase
{
    private static ?PostgresSchema $schema = null;

    protected function tearDown(): void
    {
        self::$schema?->drop();
        self::$schema = null;
    }

    /** @return iterable<string, array{Closure(): Foods}> */
    public static function adapters(): iterable
    {
        yield 'in memory' => [static fn (): Foods => new InMemoryFoods()];
        yield 'PostgreSQL' => [static function (): Foods {
            self::$schema = PostgresSchema::create();

            return new PostgresFoods(new Rows(self::$schema->pdo));
        }];
    }

    /** @param Closure(): Foods $adapter */
    #[DataProvider('adapters')]
    public function testFoodsAreKeptChangedAndRemoved(Closure $adapter): void
    {
        $foods = $adapter();
        $now = new DateTimeImmutable('2026-12-16T08:00:00Z');
        [$one, $other] = [$foods->newId($now), $foods->newId($now)];
        self::assertNotSame($one, $other);
        $names = ['tojás', '"huevo"'];
        $egg = new Food($one, 'Egg', $names, FoodUnit::Piece, new FoodValues(80.5, 7, null, 5.5), 'label');
        $bread = new Food($other, 'Árpakenyér', [], FoodUnit::Gram, new FoodValues(250), '');
        $foods->save($egg);
        $foods->save($bread);

        self::assertEquals([$bread, $egg], $foods->all());
        self::assertEquals($egg, $foods->find($one));
        self::assertNull($foods->find('none'));

        $better = new Food($one, 'Boiled egg', [], FoodUnit::Portion, new FoodValues(78), 'table');
        $foods->save($better);
        $foods->remove($other);
        $foods->remove('none');
        self::assertEquals([$better], $foods->all());
    }

    /** @param Closure(): Foods $adapter */
    #[DataProvider('adapters')]
    public function testUsualMealsAreKeptChangedAndRemoved(Closure $adapter): void
    {
        $foods = $adapter();
        $breakfast = new UsualMeal('b', 'Breakfast', [new FoodAmount('x', 1.5), new FoodAmount('y', 200)]);
        $snack = new UsualMeal('a', 'afternoon snack', [new FoodAmount('y', 1)]);
        $foods->saveUsualMeal($breakfast);
        $foods->saveUsualMeal($snack);
        self::assertEquals([$snack, $breakfast], $foods->usualMeals());

        $less = new UsualMeal('b', 'Breakfast', [new FoodAmount('y', 100)]);
        $foods->saveUsualMeal($less);
        $foods->removeUsualMeal('a');
        self::assertEquals([$less], $foods->usualMeals());
    }
}
