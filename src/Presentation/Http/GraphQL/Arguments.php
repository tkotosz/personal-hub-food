<?php

declare(strict_types=1);

namespace App\Presentation\Http\GraphQL;

use App\Domain\Day;
use App\Domain\FoodValues;
use DateTimeImmutable;
use DateTimeZone;
use Exception;
use GraphQL\Error\UserError;
use Safe\DateTimeImmutable as SafeDateTimeImmutable;

/** The arguments of a field, as the schema lets them through. */
final readonly class Arguments
{
    private const int MOST_DAYS = 400;

    /** @param array<array-key, mixed> $args */
    public static function string(array $args, string $name): string
    {
        return self::text($args, $name) ?? '';
    }

    /** @param array<array-key, mixed> $args */
    public static function text(array $args, string $name): ?string
    {
        return is_string($args[$name] ?? null) ? $args[$name] : null;
    }

    /** @param array<array-key, mixed> $args */
    public static function number(array $args, string $name): ?float
    {
        $value = $args[$name] ?? null;

        return is_int($value) || is_float($value) ? (float) $value : null;
    }

    /**
     * @param array<array-key, mixed> $args
     * @return array<array-key, mixed>
     */
    public static function input(array $args, string $name = 'input'): array
    {
        return is_array($args[$name] ?? null) ? $args[$name] : [];
    }

    /**
     * @param array<array-key, mixed> $args
     * @return list<array<array-key, mixed>>
     */
    public static function inputs(array $args, string $name): array
    {
        return array_values(array_filter(self::input($args, $name), is_array(...)));
    }

    /** @param array<array-key, mixed> $values */
    public static function values(array $values): FoodValues
    {
        return new FoodValues(
            self::number($values, 'kcal') ?? 0.0,
            self::number($values, 'protein'),
            self::number($values, 'carbohydrate'),
            self::number($values, 'fat'),
        );
    }

    /** @param array<array-key, mixed> $args */
    public static function day(array $args, string $name): Day
    {
        $day = Day::from(self::string($args, $name));

        return $day instanceof Day ? $day : throw new UserError("`$name` is not a day (2027-01-04)");
    }

    /**
     * @param array<array-key, mixed> $args
     * @return array{Day, Day}
     */
    public static function days(array $args): array
    {
        $from = self::day($args, 'from');
        $through = self::day($args, 'through');

        return match (true) {
            $through->isBefore($from) => throw new UserError('`through` is before `from`'),
            $from->plus(self::MOST_DAYS)->isBefore($through)
                => throw new UserError('At most ' . self::MOST_DAYS . ' days can be asked for'),
            default => [$from, $through],
        };
    }

    /** @param array<array-key, mixed> $args */
    public static function time(array $args, string $name): DateTimeImmutable
    {
        $value = self::string($args, $name);
        try {
            return $value === '' ? throw new Exception('empty') : new SafeDateTimeImmutable(
                $value,
                new DateTimeZone('UTC'),
            );
        } catch (Exception) {
            throw new UserError("`$name` is not a time (2027-01-04T06:30:00.000Z)");
        }
    }
}
