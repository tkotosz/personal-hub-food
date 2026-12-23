<?php

declare(strict_types=1);

namespace App\Domain;

/** What tells one dish of Teletál from another: its week, its day (1: Monday) and its code. */
final readonly class DishKey
{
    /** the days of a menu ordered for a whole week, as far as Teletál has a dish for them */
    public const array WEEKDAYS = [1, 2, 3, 4, 5];

    public function __construct(public Week $week, public int $day, public string $code)
    {
    }

    /**
     * The dishes a line of an order may bring: its own, or one a weekday.
     *
     * @return list<self>
     */
    public static function of(OrderLine $line): array
    {
        return array_map(
            static fn (int $day): self => new self($line->week, $day, $line->code),
            $line->day === null ? self::WEEKDAYS : [$line->day],
        );
    }

    /** @return non-empty-string */
    public function asString(): string
    {
        return "{$this->week->asString()} $this->day:$this->code";
    }
}
