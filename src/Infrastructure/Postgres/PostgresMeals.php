<?php

declare(strict_types=1);

namespace App\Infrastructure\Postgres;

use App\Domain\Day;
use App\Domain\FoodUnit;
use App\Domain\FoodValues;
use App\Domain\Meal;
use App\Domain\MealKind;
use App\Domain\MealLine;
use App\Domain\Meals;
use RuntimeException;

/** The meals in the service's PostgreSQL database (`migrations/002-meals.sql`). */
final readonly class PostgresMeals implements Meals
{
    public function __construct(private Rows $rows)
    {
    }

    public function between(Day $from, Day $through): array
    {
        return array_map(self::meal(...), $this->rows->read(
            "SELECT to_char(day, 'YYYY-MM-DD') AS day, kind, lines FROM meals WHERE day BETWEEN :from AND :through"
            . " ORDER BY meals.day, array_position(ARRAY['breakfast', 'lunch', 'dinner', 'snack'], kind)",
            ['from' => $from->asString(), 'through' => $through->asString()],
        ));
    }

    public function save(Meal $meal): void
    {
        $this->rows->read(
            'INSERT INTO meals (day, kind, lines) VALUES (:day, :kind, CAST(:lines AS jsonb))'
            . ' ON CONFLICT (day, kind) DO UPDATE SET lines = excluded.lines',
            [
                'day' => $meal->day->asString(),
                'kind' => $meal->kind->value,
                'lines' => Json::write(array_map(static fn (MealLine $line): array => [
                    'name' => $line->name,
                    'amount' => $line->amount,
                    'unit' => $line->unit?->value,
                    ...($line->dishDay === null ? [
                        'foodId' => $line->foodId,
                        'usualMealId' => $line->usualMealId,
                        'values' => $line->values,
                    ] : [
                        'dishDay' => $line->dishDay->asString(),
                        'dishCode' => $line->dishCode,
                    ]),
                ], $meal->lines)),
            ],
        );
    }

    public function remove(Day $day, MealKind $kind): void
    {
        $this->rows->read(
            'DELETE FROM meals WHERE day = :day AND kind = :kind',
            ['day' => $day->asString(), 'kind' => $kind->value],
        );
    }

    /** @param array<mixed> $row */
    private static function meal(array $row): Meal
    {
        return new Meal(
            self::day(Json::text($row, 'day')),
            MealKind::from(Json::text($row, 'kind')),
            array_map(self::line(...), Json::read($row['lines'] ?? null)),
        );
    }

    /** @param array<mixed> $line */
    private static function line(array $line): MealLine
    {
        $amount = Rows::float($line['amount'] ?? null);
        $name = Json::text($line, 'name');
        if (is_string($line['dishDay'] ?? null)) {
            $code = Json::text($line, 'dishCode');

            return MealLine::ofDish(self::day($line['dishDay']), $code, $name, $amount ?? 1.0, null);
        }
        $values = is_array($line['values'] ?? null)
            ? $line['values']
            : throw new RuntimeException('A stored line has no values');

        return new MealLine(
            $name,
            new FoodValues(
                Rows::float($values['kcal'] ?? null) ?? 0.0,
                Rows::float($values['protein'] ?? null),
                Rows::float($values['carbohydrate'] ?? null),
                Rows::float($values['fat'] ?? null),
            ),
            $amount,
            FoodUnit::tryFrom(Json::text($line, 'unit')),
            is_string($line['foodId'] ?? null) ? $line['foodId'] : null,
            usualMealId: is_string($line['usualMealId'] ?? null) ? $line['usualMealId'] : null,
        );
    }

    private static function day(string $day): Day
    {
        $read = Day::from($day);

        return $read instanceof Day ? $read : throw new RuntimeException('A stored meal has no day');
    }
}
