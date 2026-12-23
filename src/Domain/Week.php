<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;
use DateTimeZone;
use Safe\DateTimeImmutable as SafeDateTimeImmutable;

use function Safe\preg_match;

/** An ISO week, as Teletál publishes its menus: `2027-W01`. */
final readonly class Week
{
    public function __construct(public int $year, public int $number)
    {
    }

    /** The week of a text such as `2027-W01`; null when it is none. */
    public static function parse(string $week): ?self
    {
        return preg_match('/^(20\d{2})-W(0[1-9]|[1-4]\d|5[0-3])$/D', $week, $parts) === 1
            ? new self((int) ($parts[1] ?? 0), (int) ($parts[2] ?? 0))
            : null;
    }

    /** The week a day is in. */
    public static function of(Day $day): self
    {
        $date = new SafeDateTimeImmutable($day->asString());

        return new self((int) $date->format('o'), (int) $date->format('W'));
    }

    /** One of its days. 1: Monday, 7: Sunday. */
    public function day(int $day): Day
    {
        return Day::of(new SafeDateTimeImmutable('2000-01-01')->setISODate($this->year, $this->number, $day));
    }

    public function isBefore(self $other): bool
    {
        return $this->asString() < $other->asString();
    }

    /**
     * This many weeks from the one of a moment on, as it is in Budapest.
     *
     * @return list<self>
     */
    public static function from(DateTimeImmutable $moment, int $count): array
    {
        $here = $moment->setTimezone(new DateTimeZone('Europe/Budapest'));
        $weeks = [];
        for ($ahead = 0; $ahead < $count; ++$ahead) {
            $day = $here->modify("+$ahead weeks");
            $weeks[] = new self((int) $day->format('o'), (int) $day->format('W'));
        }

        return $weeks;
    }

    /** @return non-empty-string */
    public function asString(): string
    {
        return sprintf('%d-W%02d', $this->year, $this->number);
    }
}
