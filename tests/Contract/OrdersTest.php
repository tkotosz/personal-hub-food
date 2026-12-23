<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Domain\Confirmation;
use App\Domain\Nutrition;
use App\Domain\OrderedDish;
use App\Domain\Orders;
use App\Domain\TeletalCourse;
use App\Domain\TeletalDetails;
use App\Infrastructure\InMemory\InMemoryOrders;
use App\Infrastructure\Postgres\PostgresOrders;
use App\Infrastructure\Postgres\Rows;
use App\Infrastructure\Postgres\Transaction;
use App\Tests\Support\Made;
use App\Tests\Support\PostgresSchema;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Safe\DateTimeImmutable;
use Tkotosz\CloudEventsOutbox\EventRecorder;
use Tkotosz\CloudEventsOutbox\Pdo\PdoOutbox;

/** A contract test: the orders and their dishes in memory and in PostgreSQL; there also what the hub is told. */
final class OrdersTest extends TestCase
{
    private static ?PostgresSchema $schema = null;

    protected function tearDown(): void
    {
        self::$schema?->drop();
        self::$schema = null;
    }

    /** @return iterable<string, array{Closure(): Orders}> */
    public static function adapters(): iterable
    {
        yield 'in memory' => [static fn (): Orders => new InMemoryOrders()];
        yield 'PostgreSQL' => [static fn (): Orders => self::postgres()];
    }

    /** @param Closure(): Orders $adapter */
    #[DataProvider('adapters')]
    public function testAnOrderIsKeptOnce(Closure $adapter): void
    {
        $orders = $adapter();
        $at = new DateTimeImmutable('2026-12-16T08:00:00Z');
        $soup = Made::line('2026-W53', 1, 'A1', 'Bean soup', 900);
        $menu = Made::line('2027-W01', null, 'P', 'Menü 1', 9000);
        $back = Made::line('2026-W53', 1, 'A1', 'Bean soup', 900, -1);

        self::assertTrue($orders->add(new Confirmation('1002', [$back]), $at->modify('+1 hour')));
        self::assertTrue($orders->add(new Confirmation('1001', [$menu, $soup]), $at));
        self::assertFalse($orders->add(new Confirmation('1001', [$soup]), $at));

        // in the order they were made, the weeks asked for only
        self::assertEquals([$menu, $soup, $back], $orders->lines(Made::week('2026-W53'), Made::week('2027-W01')));
        self::assertEquals([$soup, $back], $orders->lines(Made::week('2026-W52'), Made::week('2026-W53')));
        self::assertSame([], $orders->lines(Made::week('2027-W02'), Made::week('2027-W09')));
    }

    /** @param Closure(): Orders $adapter */
    #[DataProvider('adapters')]
    public function testTheDishesAreLookedUpNewestWeekFirstAndKept(Closure $adapter): void
    {
        $orders = $adapter();
        $now = new DateTimeImmutable('2026-12-16T08:00:00Z');
        $orders->add(new Confirmation('1001', [
            Made::line('2026-W53', 2, 'A1', 'Bean soup', 900),
            Made::line('2027-W01', 3, 'B1', 'Pea soup', 900),
            Made::line('2027-W01', 1, 'A9', 'Corn soup', 900, -1),
        ]), $now);
        [$newer, $older] = [Made::dish('2027-W01', 3, 'B1'), Made::dish('2026-W53', 2, 'A1')];
        $all = [Made::week('2026-W53'), Made::week('2027-W01')];
        self::assertEquals([new OrderedDish($older), new OrderedDish($newer)], $orders->dishes(...$all));

        self::assertEquals(new OrderedDish($newer), $orders->toLookUp($now));
        $details = new TeletalDetails([
            new TeletalCourse('Pea soup', 150, null, null, null, null, new Nutrition(1.5)),
        ]);
        $orders->keepDish(new OrderedDish($newer, $details), null);
        self::assertEquals(new OrderedDish($older), $orders->toLookUp($now));
        $orders->keepDish(new OrderedDish($older, null, false), $now->modify('+1 day'));
        self::assertNull($orders->toLookUp($now));
        self::assertEquals(new OrderedDish($older, null, false), $orders->toLookUp($now->modify('+1 day')));

        // looked up again: what is known stays
        $orders->lookAgain($newer, $now);
        self::assertEquals(new OrderedDish($newer, $details), $orders->toLookUp($now));
        self::assertEquals(
            [new OrderedDish($older, null, false), new OrderedDish($newer, $details)],
            $orders->dishes(...$all),
        );

        // another order of the same dish loses nothing
        $orders->add(new Confirmation('1002', [Made::line('2027-W01', 3, 'B1', 'Pea soup', 900)]), $now);
        self::assertEquals(
            [new OrderedDish($newer, $details)],
            $orders->dishes(Made::week('2027-W01'), Made::week('2027-W01')),
        );
    }

    public function testTheHubIsToldOfAnOrderOnce(): void
    {
        $orders = self::postgres();
        $order = new Confirmation('1001', [Made::line('2026-W53', 2, 'A1', 'Bean soup', 900, 2)]);
        $orders->add($order, new DateTimeImmutable('2026-12-16T08:00:00Z'));
        $orders->add($order, new DateTimeImmutable('2026-12-16T09:00:00Z'));

        $events = self::$schema?->pdo->query('SELECT event FROM outbox');
        self::assertNotNull($events);
        self::assertNotFalse($events);
        $event = $events->fetchColumn();
        self::assertIsString($event);
        self::assertStringContainsString('"type":"food.order.recorded"', $event);
        self::assertStringContainsString('"weeks":["2026-W53"],"price":1800', $event);
        self::assertFalse($events->fetchColumn());
    }

    private static function postgres(): PostgresOrders
    {
        self::$schema = PostgresSchema::create();
        $pdo = self::$schema->pdo;

        return new PostgresOrders(
            new Rows($pdo),
            new Transaction($pdo),
            new EventRecorder(new PdoOutbox($pdo), 'food'),
        );
    }
}
