<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Domain\CalorieGoals;
use App\Infrastructure\InMemory\InMemoryCalorieGoals;
use App\Infrastructure\Postgres\PostgresCalorieGoals;
use App\Infrastructure\Postgres\Rows;
use App\Tests\Support\Made;
use App\Tests\Support\PostgresSchema;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** A contract test: the goals in memory and in PostgreSQL. */
final class CalorieGoalsTest extends TestCase
{
    private static ?PostgresSchema $schema = null;

    protected function tearDown(): void
    {
        self::$schema?->drop();
        self::$schema = null;
    }

    /** @return iterable<string, array{Closure(): CalorieGoals}> */
    public static function adapters(): iterable
    {
        yield 'in memory' => [static fn (): CalorieGoals => new InMemoryCalorieGoals()];
        yield 'PostgreSQL' => [static function (): CalorieGoals {
            self::$schema = PostgresSchema::create();

            return new PostgresCalorieGoals(new Rows(self::$schema->pdo));
        }];
    }

    /** @param Closure(): CalorieGoals $adapter */
    #[DataProvider('adapters')]
    public function testGoalsAreKeptByTheirDayOneADay(Closure $adapter): void
    {
        $goals = $adapter();
        self::assertSame([], $goals->all());
        $later = Made::goal('2026-12-20', 200);
        $first = Made::goal('2026-12-16', -300);
        foreach ([$later, Made::goal('2026-12-16', 0), $first] as $goal) {
            $goals->save($goal);
        }

        self::assertEquals([$first, $later], $goals->all());
    }
}
