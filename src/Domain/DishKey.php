<?php

declare(strict_types=1);

namespace App\Domain;

/** What tells one dish of Teletál from another: its week, its day (1: Monday) and its code. */
final readonly class DishKey
{
    /** the days of a menu ordered for a whole week, as far as Teletál has a dish for them */
    public const array WEEKDAYS = [1, 2, 3, 4, 5];
    /** Teletál's menus for a whole day: Full Day, the one for intermittent fasting, the two for insulin resistance */
    private const array WHOLE_DAY = ['Z10', 'Z11', 'IR', 'IRN'];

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

    /** Whether the day's other meals come with it. Teletál does not say which of its courses is which meal. */
    public function isForTheWholeDay(): bool
    {
        return in_array($this->code, self::WHOLE_DAY, true);
    }

    /** The dish with this code on a day. */
    public static function on(Day $day, string $code): self
    {
        return new self(Week::of($day), $day->weekday(), $code);
    }

    /** @return non-empty-string */
    public function asString(): string
    {
        return "{$this->week->asString()} $this->day:$this->code";
    }
}
