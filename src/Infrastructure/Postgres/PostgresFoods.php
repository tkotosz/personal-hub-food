<?php

declare(strict_types=1);

namespace App\Infrastructure\Postgres;

use App\Domain\Food;
use App\Domain\FoodAmount;
use App\Domain\Foods;
use App\Domain\FoodUnit;
use App\Domain\FoodValues;
use App\Domain\UsualMeal;
use App\Domain\Words;
use App\Infrastructure\Uuid7;
use DateTimeImmutable;
use RuntimeException;

use function Safe\json_decode;

/** The table of foods in the service's PostgreSQL database (`migrations/002-meals.sql`). */
final readonly class PostgresFoods implements Foods
{
    public function __construct(private Rows $rows)
    {
    }

    public function newId(DateTimeImmutable $now): string
    {
        return Uuid7::at($now);
    }

    public function all(): array
    {
        $foods = array_map(self::food(...), $this->rows->read('SELECT * FROM foods', []));
        usort($foods, static fn (Food $a, Food $b): int => [Words::plain($a->name), $a->id]
            <=> [Words::plain($b->name), $b->id]);

        return $foods;
    }

    public function find(string $id): ?Food
    {
        $rows = $this->rows->read('SELECT * FROM foods WHERE id = :id', ['id' => $id]);

        return $rows === [] ? null : self::food($rows[0]);
    }

    public function save(Food $food): void
    {
        $this->rows->read(
            'INSERT INTO foods (id, name, other_names, unit, kcal, protein, carbohydrate, fat, source)'
            . ' VALUES (:id, :name, CAST(:others AS jsonb), :unit, :kcal, :protein, :carbohydrate, :fat, :source)'
            . ' ON CONFLICT (id) DO UPDATE SET name = excluded.name, other_names = excluded.other_names,'
            . ' unit = excluded.unit, kcal = excluded.kcal, protein = excluded.protein,'
            . ' carbohydrate = excluded.carbohydrate, fat = excluded.fat, source = excluded.source',
            [
                'id' => $food->id,
                'name' => $food->name,
                'others' => Json::write($food->otherNames),
                'unit' => $food->unit->value,
                'kcal' => (string) $food->values->kcal,
                'protein' => self::number($food->values->protein),
                'carbohydrate' => self::number($food->values->carbohydrate),
                'fat' => self::number($food->values->fat),
                'source' => $food->source,
            ],
        );
    }

    public function remove(string $id): void
    {
        $this->rows->read('DELETE FROM foods WHERE id = :id', ['id' => $id]);
    }

    public function usualMeals(): array
    {
        $meals = array_map(self::usualMeal(...), $this->rows->read('SELECT * FROM usual_meals', []));
        usort($meals, static fn (UsualMeal $a, UsualMeal $b): int => [Words::plain($a->name), $a->id]
            <=> [Words::plain($b->name), $b->id]);

        return $meals;
    }

    public function saveUsualMeal(UsualMeal $meal): void
    {
        $this->rows->read(
            'INSERT INTO usual_meals (id, name, foods) VALUES (:id, :name, CAST(:foods AS jsonb))'
            . ' ON CONFLICT (id) DO UPDATE SET name = excluded.name, foods = excluded.foods',
            ['id' => $meal->id, 'name' => $meal->name, 'foods' => Json::write($meal->foods)],
        );
    }

    public function removeUsualMeal(string $id): void
    {
        $this->rows->read('DELETE FROM usual_meals WHERE id = :id', ['id' => $id]);
    }

    private static function number(?float $value): ?string
    {
        return $value === null ? null : (string) $value;
    }

    /** @param array<mixed> $row */
    private static function food(array $row): Food
    {
        $others = json_decode(Json::text($row, 'other_names'), true);

        return new Food(
            Json::text($row, 'id'),
            Json::text($row, 'name'),
            array_values(array_filter(is_array($others) ? $others : [], is_string(...))),
            FoodUnit::from(Json::text($row, 'unit')),
            new FoodValues(
                Rows::float($row['kcal'] ?? null) ?? 0.0,
                Rows::float($row['protein'] ?? null),
                Rows::float($row['carbohydrate'] ?? null),
                Rows::float($row['fat'] ?? null),
            ),
            Json::text($row, 'source'),
        );
    }

    /** @param array<mixed> $row */
    private static function usualMeal(array $row): UsualMeal
    {
        $foods = array_map(static fn (array $food): FoodAmount => new FoodAmount(
            Json::text($food, 'foodId'),
            Rows::float($food['amount'] ?? null) ?? 0.0,
        ), Json::read($row['foods'] ?? null));

        return $foods === []
            ? throw new RuntimeException('A stored usual meal has no food')
            : new UsualMeal(Json::text($row, 'id'), Json::text($row, 'name'), $foods);
    }
}
