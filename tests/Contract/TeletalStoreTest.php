<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Domain\Allergen;
use App\Domain\MenuStatus;
use App\Domain\Nutrition;
use App\Domain\TeletalCourse;
use App\Domain\TeletalCourseKind;
use App\Domain\TeletalDetails;
use App\Domain\TeletalDish;
use App\Domain\TeletalDishType;
use App\Domain\TeletalMenu;
use App\Domain\TeletalProblem;
use App\Domain\TeletalStore;
use App\Infrastructure\InMemory\InMemoryTeletalStore;
use App\Infrastructure\Postgres\PostgresTeletalStore;
use App\Infrastructure\Postgres\Rows;
use App\Infrastructure\Postgres\Transaction;
use App\Tests\Support\Made;
use App\Tests\Support\PostgresSchema;
use Closure;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Safe\DateTimeImmutable;
use Tkotosz\CloudEventsOutbox\EventRecorder;
use Tkotosz\CloudEventsOutbox\Pdo\PdoOutbox;

/**
 * A contract test: Teletál's menus, their status and the details in memory and in PostgreSQL. In PostgreSQL also what
 * the hub is told, and that Teletál is asked by one request at a time.
 */
final class TeletalStoreTest extends TestCase
{
    private static ?PostgresSchema $schema = null;

    protected function tearDown(): void
    {
        self::$schema?->drop();
        self::$schema = null;
    }

    /** @return iterable<string, array{Closure(): TeletalStore}> */
    public static function adapters(): iterable
    {
        yield 'in memory' => [static fn (): TeletalStore => new InMemoryTeletalStore()];
        yield 'PostgreSQL' => [static fn (): TeletalStore => self::postgres()];
    }

    /** @param Closure(): TeletalStore $adapter */
    #[DataProvider('adapters')]
    public function testAMenuIsKeptUntilItsWeekIsOver(Closure $adapter): void
    {
        $store = $adapter();
        self::assertSame([], $store->menus());
        $last = self::menu('2026-W53', 'Bean soup');
        $first = self::menu('2027-W01', 'Corn soup');

        $store->keepMenu($first, false);
        $store->keepMenu($last, false);
        self::assertEquals([$last, $first], $store->menus());
        self::assertEquals($first, $store->menu(Made::week('2027-W01')));
        self::assertNull($store->menu(Made::week('2027-W02')));

        $changed = self::menu('2027-W01', 'Leek soup');
        $store->keepMenu($changed, false);
        $store->dropBefore(Made::week('2027-W01'));
        self::assertEquals([$changed], $store->menus());
    }

    /** @param Closure(): TeletalStore $adapter */
    #[DataProvider('adapters')]
    public function testDetailsAreKeptUntilTheirWeekIsOverOrItsMenuChanges(Closure $adapter): void
    {
        $store = $adapter();
        $dish = Made::dish('2027-W01', 1, 'Q');
        $later = Made::dish('2027-W02', 1, 'Q');
        $full = self::details();
        self::assertNull($store->details($dish));

        $store->keepDetails($dish, $full);
        $store->keepDetails(Made::dish('2027-W01', 2, 'Q'), new TeletalDetails([]));
        $store->keepDetails($later, new TeletalDetails([]));
        self::assertEquals($full, $store->details($dish));
        self::assertEquals(new TeletalDetails([]), $store->details(Made::dish('2027-W01', 2, 'Q')));
        self::assertNull($store->details(Made::dish('2027-W01', 1, 'P')));

        $store->keepMenu(self::menu('2027-W01', 'Corn soup'), false);
        self::assertNull($store->details($dish));
        self::assertNotNull($store->details($later));
        $store->dropBefore(Made::week('2027-W03'));
        self::assertNull($store->details($later));
    }

    /** @param Closure(): TeletalStore $adapter */
    #[DataProvider('adapters')]
    public function testTheStatusIsKept(Closure $adapter): void
    {
        $store = $adapter();
        self::assertEquals(new MenuStatus(), $store->status());

        $at = new DateTimeImmutable('2026-12-16T08:00:00.123456Z');
        $status = new MenuStatus($at, $at->modify('-1 day'), $at, new TeletalProblem('Down', 'Wait.'));
        $store->saveStatus($status);
        self::assertEquals($status, $store->status());

        $store->askFetch();
        self::assertTrue($store->status()->asked);
        self::assertEquals($at, $store->status()->lastFetchAt);
        $store->saveStatus(new MenuStatus($at, $at));
        self::assertEquals(new MenuStatus($at, $at), $store->status());
    }

    public function testTheHubIsToldOfAMenuOnlyWhenItShouldBe(): void
    {
        $store = self::postgres();
        $store->keepMenu(self::menu('2027-W01', 'Corn soup'), true);
        $store->keepMenu(self::menu('2027-W01', 'Leek soup'), false);

        $events = self::column(self::$schema?->pdo, 'SELECT event FROM outbox');
        self::assertCount(1, $events);
        self::assertStringContainsString('"type":"food.menu.published"', (string) $events[0]);
        self::assertStringContainsString('"week":"2027-W01","dishes":2', (string) $events[0]);
    }

    public function testTeletalIsAskedByOneRequestAtATime(): void
    {
        $store = self::postgres();
        $other = PostgresSchema::connect();
        $free = static fn (): array => self::column($other, 'SELECT pg_try_advisory_xact_lock(7383538)');

        self::assertSame([false], $store->oneAtATime($free));
        self::assertSame([true], $free());
        try {
            $store->oneAtATime(static fn () => throw new RuntimeException('broken'));
        } catch (RuntimeException $exception) {
            self::assertSame('broken', $exception->getMessage());
        }
        self::assertSame([true], $free(), 'one that breaks holds up no other');
    }

    private static function details(): TeletalDetails
    {
        $photo = 'https://www.teletal.hu/etel_kepek/a.jpg';

        return new TeletalDetails([
            new TeletalCourse(
                'Soup',
                200.5,
                TeletalCourseKind::Soup,
                $photo,
                [Allergen::Egg],
                'víz, tojás',
                new Nutrition(10.5, 2, 30, 4.1, 5, 12, 1.2),
            ),
            new TeletalCourse('Rice', 0, null, null, [], null, new Nutrition(protein: 0)),
            new TeletalCourse('Cake', 300, TeletalCourseKind::Dessert, null, null, null),
        ]);
    }

    /** @param non-empty-string $dish */
    private static function menu(string $week, string $dish): TeletalMenu
    {
        return new TeletalMenu(Made::week($week), "\"$dish\"", [
            new TeletalDish(1, 'A1', $dish, true, 900, 'Levesek', 'Levesek', TeletalDishType::Soup),
            new TeletalDish(6, 'Q', 'Menü 2', false, 2100, 'Menük', 'Menü 2', null),
        ]);
    }

    /**
     * @return list<bool|int|float|string|null>
     * @phpstan-impure
     */
    private static function column(?PDO $pdo, string $sql): array
    {
        self::assertNotNull($pdo);
        $query = $pdo->prepare($sql);
        $query->execute();

        return array_values(array_filter($query->fetchAll(PDO::FETCH_COLUMN), is_scalar(...)));
    }

    private static function postgres(): PostgresTeletalStore
    {
        self::$schema = PostgresSchema::create();
        $pdo = self::$schema->pdo;

        return new PostgresTeletalStore(
            $pdo,
            new Rows($pdo),
            new Transaction($pdo),
            new EventRecorder(new PdoOutbox($pdo), 'food'),
        );
    }
}
