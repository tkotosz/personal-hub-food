<?php

declare(strict_types=1);

namespace App\Infrastructure\Postgres;

use App\Domain\DishKey;
use App\Domain\MenuStatus;
use App\Domain\TeletalDetails;
use App\Domain\TeletalDish;
use App\Domain\TeletalDishType;
use App\Domain\TeletalMenu;
use App\Domain\TeletalProblem;
use App\Domain\TeletalStore;
use App\Domain\Week;
use PDO;
use RuntimeException;
use Tkotosz\CloudEventsOutbox\EventRecorder;

/** Teletál's menus and details in the service's PostgreSQL database (`migrations/001-lunch.sql`). */
final readonly class PostgresTeletalStore implements TeletalStore
{
    /** the number of the lock Teletál is asked under */
    private const int LOCK = 7_383_538;

    public function __construct(
        private PDO $pdo,
        private Rows $rows,
        private Transaction $transaction,
        private EventRecorder $events,
    ) {
    }

    public function menus(): array
    {
        return array_map(
            self::menuOf(...),
            $this->rows->read('SELECT * FROM teletal_menus ORDER BY week COLLATE "C"', []),
        );
    }

    public function menu(Week $week): ?TeletalMenu
    {
        $rows = $this->rows->read('SELECT * FROM teletal_menus WHERE week = :week', ['week' => $week->asString()]);

        return $rows === [] ? null : self::menuOf($rows[0]);
    }

    public function keepMenu(TeletalMenu $menu, bool $tell): void
    {
        $week = $menu->week->asString();
        $this->transaction->run(function () use ($menu, $tell, $week): void {
            $this->rows->read(
                'INSERT INTO teletal_menus (week, version, dishes) VALUES (:week, :version, CAST(:dishes AS jsonb))'
                . ' ON CONFLICT (week) DO UPDATE SET version = excluded.version, dishes = excluded.dishes',
                ['week' => $week, 'version' => $menu->version, 'dishes' => Json::write($menu->dishes)],
            );
            $this->rows->read('DELETE FROM teletal_details WHERE week = :week', ['week' => $week]);
            if ($tell) {
                $this->events->record('food.menu.published', $week, [
                    'week' => $week,
                    'dishes' => count($menu->dishes),
                    'url' => "https://www.teletal.hu/etlap/{$menu->week->number}",
                ]);
            }
        }, "Teletál's menu of $week could not be kept");
    }

    public function dropBefore(Week $week): void
    {
        $before = ['week' => $week->asString()];
        $this->rows->read('DELETE FROM teletal_menus WHERE week COLLATE "C" < :week', $before);
        $this->rows->read('DELETE FROM teletal_details WHERE week COLLATE "C" < :week', $before);
    }

    public function details(DishKey $dish): ?TeletalDetails
    {
        $rows = $this->rows->read(
            'SELECT courses FROM teletal_details WHERE week = :week AND day = :day AND code = :code',
            self::key($dish),
        );

        return $rows === [] ? null : new TeletalDetails(Json::courses($rows[0]['courses'] ?? null));
    }

    public function keepDetails(DishKey $dish, TeletalDetails $details): void
    {
        $this->rows->read(
            'INSERT INTO teletal_details (week, day, code, courses)'
            . ' VALUES (:week, :day, :code, CAST(:courses AS jsonb))'
            . ' ON CONFLICT (week, day, code) DO UPDATE SET courses = excluded.courses',
            [...self::key($dish), 'courses' => Json::write($details->courses)],
        );
    }

    public function status(): MenuStatus
    {
        $columns = array_map(Times::column(...), ['last_fetch_at', 'last_success_at', 'failing_since']);
        $row = $this->rows->read(
            'SELECT problem, what_to_do, asked, ' . implode(', ', $columns) . ' FROM menu_status',
            [],
        )[0] ?? [];
        $problem = Json::text($row, 'problem');

        return new MenuStatus(
            Times::read($row['last_fetch_at'] ?? null),
            Times::read($row['last_success_at'] ?? null),
            Times::read($row['failing_since'] ?? null),
            $problem === '' ? null : new TeletalProblem($problem, Json::text($row, 'what_to_do')),
            ($row['asked'] ?? null) === true,
        );
    }

    public function saveStatus(MenuStatus $status): void
    {
        $this->rows->read(
            'UPDATE menu_status SET last_fetch_at = :fetch, last_success_at = :success, failing_since = :failing,'
            . ' problem = :problem, what_to_do = :what, asked = CAST(:asked AS boolean)',
            [
                'fetch' => Times::write($status->lastFetchAt),
                'success' => Times::write($status->lastSuccessAt),
                'failing' => Times::write($status->failingSince),
                'problem' => $status->problem?->message,
                'what' => $status->problem?->whatToDo,
                'asked' => $status->asked ? 'true' : 'false',
            ],
        );
    }

    public function askFetch(): void
    {
        $this->rows->read('UPDATE menu_status SET asked = TRUE', []);
    }

    public function oneAtATime(callable $ask): mixed
    {
        $this->pdo->beginTransaction();
        try {
            // held until the transaction ends, also when the connection is lost
            $this->rows->read('SELECT pg_advisory_xact_lock(' . self::LOCK . ')', []);
            $answer = $ask();
            $this->pdo->commit();

            return $answer;
        } finally {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
        }
    }

    /** @return array{week: string, day: string, code: string} */
    private static function key(DishKey $dish): array
    {
        return ['week' => $dish->week->asString(), 'day' => (string) $dish->day, 'code' => $dish->code];
    }

    /** @param array<mixed> $row */
    private static function menuOf(array $row): TeletalMenu
    {
        $week = Week::parse(Json::text($row, 'week'))
            ?? throw new RuntimeException('A stored menu of Teletál has no week');

        return new TeletalMenu($week, Json::text($row, 'version'), array_map(
            static fn (array $dish): TeletalDish => new TeletalDish(
                Rows::int($dish['day'] ?? null) ?? 0,
                Json::text($dish, 'code'),
                Json::text($dish, 'name'),
                ($dish['named'] ?? null) === true,
                Rows::int($dish['price'] ?? null) ?? 0,
                Json::text($dish, 'category'),
                Json::text($dish, 'menuName'),
                TeletalDishType::tryFrom(Json::text($dish, 'type')),
            ),
            Json::read($row['dishes'] ?? null),
        ));
    }
}
