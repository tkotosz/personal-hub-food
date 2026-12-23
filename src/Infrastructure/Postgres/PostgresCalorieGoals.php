<?php

declare(strict_types=1);

namespace App\Infrastructure\Postgres;

use App\Domain\CalorieGoal;
use App\Domain\CalorieGoals;
use App\Domain\Day;
use RuntimeException;

/** The goals in the service's PostgreSQL database (`migrations/003-calorie-goals.sql`). */
final readonly class PostgresCalorieGoals implements CalorieGoals
{
    public function __construct(private Rows $rows)
    {
    }

    public function all(): array
    {
        return array_map(self::goal(...), $this->rows->read(
            "SELECT to_char(from_day, 'YYYY-MM-DD') AS from_day, calories FROM calorie_goals"
            . ' ORDER BY calorie_goals.from_day',
            [],
        ));
    }

    public function save(CalorieGoal $goal): void
    {
        $this->rows->read(
            'INSERT INTO calorie_goals (from_day, calories) VALUES (:from, :calories)'
            . ' ON CONFLICT (from_day) DO UPDATE SET calories = excluded.calories',
            ['from' => $goal->from->asString(), 'calories' => (string) $goal->calories],
        );
    }

    /** @param array<mixed> $row */
    private static function goal(array $row): CalorieGoal
    {
        $from = Day::from(Json::text($row, 'from_day'));
        $goal = $from instanceof Day ? CalorieGoal::from($from, Rows::int($row['calories'] ?? null) ?? 0) : null;

        return $goal instanceof CalorieGoal ? $goal : throw new RuntimeException('A stored goal is not one');
    }
}
