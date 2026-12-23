<?php

declare(strict_types=1);

namespace App\Infrastructure\Postgres;

use App\Domain\Allergen;
use App\Domain\Nutrition;
use App\Domain\TeletalCourse;
use App\Domain\TeletalCourseKind;
use JsonException;
use RuntimeException;

use function Safe\json_decode;
use function Safe\json_encode;

/** What goes into the database as JSON: lists of values with public properties, such as the courses of a dish. */
final readonly class Json
{
    /** @param list<object|array<string, mixed>|string> $values of an object its public properties, an enum as its value */
    public static function write(array $values): string
    {
        try {
            return json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (JsonException $exception) {
            throw new RuntimeException('It is no JSON: ' . $exception->getMessage(), 0, $exception);
        }
    }

    /** @return list<array<mixed>> */
    public static function read(mixed $json): array
    {
        $values = is_string($json) ? json_decode($json, true) : null;

        return is_array($values)
            ? array_values(array_filter($values, is_array(...)))
            : throw new RuntimeException('A stored list is not one');
    }

    /** @return list<TeletalCourse> */
    public static function courses(mixed $json): array
    {
        return array_map(self::course(...), self::read($json));
    }

    /** @param array<mixed> $values */
    public static function text(array $values, string $name): string
    {
        return is_string($values[$name] ?? null) ? $values[$name] : '';
    }

    /** @param array<mixed> $course */
    private static function course(array $course): TeletalCourse
    {
        $allergens = $course['allergens'] ?? null;
        $nutrition = is_array($course['nutrition'] ?? null) ? $course['nutrition'] : [];
        $grams = static fn (string $name): ?float => Rows::float($nutrition[$name] ?? null);

        return new TeletalCourse(
            self::text($course, 'name'),
            Rows::float($course['kcal'] ?? null) ?? 0.0,
            TeletalCourseKind::tryFrom(self::text($course, 'kind')),
            is_string($course['photo'] ?? null) ? $course['photo'] : null,
            // an allergen stored that is not known any more must not be left out
            is_array($allergens) ? array_map(
                static fn (mixed $name): Allergen => Allergen::from(is_string($name) ? $name : ''),
                array_values($allergens),
            ) : null,
            is_string($course['ingredients'] ?? null) ? $course['ingredients'] : null,
            new Nutrition(
                $grams('fat'),
                $grams('saturates'),
                $grams('carbohydrate'),
                $grams('sugar'),
                $grams('fiber'),
                $grams('protein'),
                $grams('salt'),
            ),
        );
    }
}
