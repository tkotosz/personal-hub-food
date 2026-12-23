<?php

declare(strict_types=1);

namespace App\Domain;

/** What Teletál confirmed: the order's number and its lines. A change or a cancellation is an order of its own. */
final readonly class Confirmation
{
    /** @param non-empty-list<OrderLine> $lines */
    public function __construct(public string $number, public array $lines)
    {
    }

    public function price(): int
    {
        return array_sum(array_map(static fn (OrderLine $line): int => $line->price(), $this->lines));
    }

    /**
     * The dishes it brings, those taken back left out.
     *
     * @return list<DishKey>
     */
    public function ordered(): array
    {
        $dishes = [];
        foreach ($this->lines as $line) {
            foreach ($line->quantity > 0 ? DishKey::of($line) : [] as $dish) {
                $dishes[$dish->asString()] = $dish;
            }
        }

        return array_values($dishes);
    }

    /** @return list<Week> the weeks it is for, the first one first */
    public function weeks(): array
    {
        $weeks = [];
        foreach ($this->lines as $line) {
            $weeks[$line->week->asString()] = $line->week;
        }
        ksort($weeks);

        return array_values($weeks);
    }
}
