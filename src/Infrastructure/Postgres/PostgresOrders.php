<?php

declare(strict_types=1);

namespace App\Infrastructure\Postgres;

use App\Domain\Confirmation;
use App\Domain\DishKey;
use App\Domain\OrderedDish;
use App\Domain\OrderLine;
use App\Domain\Orders;
use App\Domain\TeletalDetails;
use App\Domain\Week;
use App\Infrastructure\Uuid7;
use DateTimeImmutable;
use RuntimeException;
use Tkotosz\CloudEventsOutbox\EventRecorder;

/** The orders in the service's PostgreSQL database (`migrations/001-lunch.sql`). */
final readonly class PostgresOrders implements Orders
{
    public function __construct(
        private Rows $rows,
        private Transaction $transaction,
        private EventRecorder $events,
    ) {
    }

    public function add(Confirmation $confirmation, DateTimeImmutable $orderedAt): bool
    {
        $id = Uuid7::at($orderedAt);
        $new = false;
        $this->transaction->run(function () use ($confirmation, $orderedAt, $id, &$new): void {
            $new = $this->rows->read(
                'INSERT INTO orders (id, number, ordered_at) VALUES (:id, :number, :at)'
                . ' ON CONFLICT (number) DO NOTHING RETURNING id',
                ['id' => $id, 'number' => $confirmation->number, 'at' => Times::write($orderedAt)],
            ) !== [];
            if (!$new) {
                return;
            }
            foreach ($confirmation->lines as $position => $line) {
                $this->rows->read(
                    'INSERT INTO order_lines (order_id, position, week, day, code, name, unit_price, quantity)'
                    . ' VALUES (:order, :position, :week, :day, :code, :name, :price, :quantity)',
                    [
                        'order' => $id,
                        'position' => (string) $position,
                        'week' => $line->week->asString(),
                        'day' => $line->day === null ? null : (string) $line->day,
                        'code' => $line->code,
                        'name' => $line->name,
                        'price' => (string) $line->unitPrice,
                        'quantity' => (string) $line->quantity,
                    ],
                );
            }
            foreach ($confirmation->ordered() as $dish) {
                $this->rows->read(
                    'INSERT INTO ordered_dishes (week, day, code, look_up_at) VALUES (:week, :day, :code, :at)'
                    . ' ON CONFLICT (week, day, code) DO NOTHING',
                    [...self::key($dish), 'at' => Times::write($orderedAt)],
                );
            }
            $this->events->record('food.order.recorded', $id, [
                'orderId' => $id,
                'weeks' => array_map(static fn (Week $week): string => $week->asString(), $confirmation->weeks()),
                'price' => $confirmation->price(),
            ]);
        }, 'The order could not be kept');

        return $new;
    }

    public function lines(Week $from, Week $through): array
    {
        return array_map(static fn (array $row): OrderLine => new OrderLine(
            self::week($row),
            Rows::int($row['day'] ?? null),
            Json::text($row, 'code'),
            Json::text($row, 'name'),
            Rows::int($row['unit_price'] ?? null) ?? 0,
            Rows::int($row['quantity'] ?? null) ?? 0,
        ), $this->rows->read(
            'SELECT line.* FROM order_lines line JOIN orders ON orders.id = line.order_id'
            . ' WHERE line.week COLLATE "C" BETWEEN :from AND :through'
            . ' ORDER BY orders.ordered_at, orders.id, line.position',
            ['from' => $from->asString(), 'through' => $through->asString()],
        ));
    }

    public function dishes(Week $from, Week $through): array
    {
        return array_map(self::dish(...), $this->rows->read(
            'SELECT week, day, code, found, courses FROM ordered_dishes'
            . ' WHERE week COLLATE "C" BETWEEN :from AND :through'
            . ' ORDER BY week COLLATE "C", day, code COLLATE "C"',
            ['from' => $from->asString(), 'through' => $through->asString()],
        ));
    }

    public function toLookUp(DateTimeImmutable $now): ?OrderedDish
    {
        $rows = $this->rows->read(
            'SELECT week, day, code, found, courses FROM ordered_dishes WHERE look_up_at <= :now'
            . ' ORDER BY week COLLATE "C" DESC, day, code COLLATE "C" LIMIT 1',
            ['now' => Times::write($now)],
        );

        return $rows === [] ? null : self::dish($rows[0]);
    }

    public function keepDish(OrderedDish $dish, ?DateTimeImmutable $again): void
    {
        $looked = $dish->details !== null || !$dish->exists;
        $this->rows->read(
            'UPDATE ordered_dishes SET found = CAST(:found AS boolean), courses = CAST(:courses AS jsonb),'
            . ' look_up_at = :again WHERE week = :week AND day = :day AND code = :code',
            [
                ...self::key($dish->key),
                'found' => $looked ? ($dish->exists ? 'true' : 'false') : null,
                'courses' => $dish->details === null ? null : Json::write($dish->details->courses),
                'again' => Times::write($again),
            ],
        );
    }

    public function lookAgain(DishKey $dish, DateTimeImmutable $at): void
    {
        $this->rows->read(
            'UPDATE ordered_dishes SET look_up_at = :at WHERE week = :week AND day = :day AND code = :code',
            [...self::key($dish), 'at' => Times::write($at)],
        );
    }

    /** @return array{week: string, day: string, code: string} */
    private static function key(DishKey $dish): array
    {
        return ['week' => $dish->week->asString(), 'day' => (string) $dish->day, 'code' => $dish->code];
    }

    /** @param array<mixed> $row */
    private static function dish(array $row): OrderedDish
    {
        return new OrderedDish(
            new DishKey(self::week($row), Rows::int($row['day'] ?? null) ?? 0, Json::text($row, 'code')),
            ($row['courses'] ?? null) === null ? null : new TeletalDetails(Json::courses($row['courses'])),
            ($row['found'] ?? null) !== false,
        );
    }

    /** @param array<mixed> $row */
    private static function week(array $row): Week
    {
        return Week::parse(Json::text($row, 'week')) ?? throw new RuntimeException('A stored order has no week');
    }
}
