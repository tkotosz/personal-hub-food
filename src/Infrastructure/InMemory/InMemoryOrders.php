<?php

declare(strict_types=1);

namespace App\Infrastructure\InMemory;

use App\Domain\Confirmation;
use App\Domain\DishKey;
use App\Domain\OrderedDish;
use App\Domain\OrderLine;
use App\Domain\Orders;
use App\Domain\Week;
use DateTimeImmutable;

/** The orders in memory, for the application tests. */
final class InMemoryOrders implements Orders
{
    /** @var array<array-key, array{DateTimeImmutable, Confirmation}> by the order's number */
    private array $orders = [];
    /** @var array<string, OrderedDish> by `DishKey::asString()` */
    private array $dishes = [];
    /** @var array<string, DateTimeImmutable> when to look a dish up, by `DishKey::asString()` */
    private array $lookUpAt = [];

    public function add(Confirmation $confirmation, DateTimeImmutable $orderedAt): bool
    {
        if (isset($this->orders[$confirmation->number])) {
            return false;
        }
        $this->orders[$confirmation->number] = [$orderedAt, $confirmation];
        foreach ($confirmation->ordered() as $key) {
            $id = $key->asString();
            if (!isset($this->dishes[$id])) {
                $this->dishes[$id] = new OrderedDish($key);
                $this->lookUpAt[$id] = $orderedAt;
            }
        }

        return true;
    }

    public function lines(Week $from, Week $through): array
    {
        $orders = $this->orders;
        uasort($orders, static fn (array $a, array $b): int => $a[0] <=> $b[0]);
        $lines = [];
        foreach ($orders as [, $confirmation]) {
            array_push($lines, ...$confirmation->lines);
        }

        return array_values(array_filter(
            $lines,
            static fn (OrderLine $line): bool => self::within($line->week, $from, $through),
        ));
    }

    public function dishes(Week $from, Week $through): array
    {
        ksort($this->dishes);

        return array_values(array_filter(
            $this->dishes,
            static fn (OrderedDish $dish): bool => self::within($dish->key->week, $from, $through),
        ));
    }

    public function toLookUp(DateTimeImmutable $now): ?OrderedDish
    {
        $due = array_filter(
            $this->dishes,
            fn (OrderedDish $dish): bool => isset($this->lookUpAt[$dish->key->asString()])
                && $this->lookUpAt[$dish->key->asString()] <= $now,
        );
        usort($due, static fn (OrderedDish $a, OrderedDish $b): int => [$b->key->week->asString(), $a->key->asString()]
            <=> [$a->key->week->asString(), $b->key->asString()]);

        return $due[0] ?? null;
    }

    public function keepDish(OrderedDish $dish, ?DateTimeImmutable $again): void
    {
        $id = $dish->key->asString();
        $this->dishes[$id] = $dish;
        unset($this->lookUpAt[$id]);
        if ($again !== null) {
            $this->lookUpAt[$id] = $again;
        }
    }

    public function lookAgain(DishKey $dish, DateTimeImmutable $at): void
    {
        if (isset($this->dishes[$dish->asString()])) {
            $this->lookUpAt[$dish->asString()] = $at;
        }
    }

    private static function within(Week $week, Week $from, Week $through): bool
    {
        return !$week->isBefore($from) && !$through->isBefore($week);
    }
}
