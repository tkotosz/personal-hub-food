<?php

declare(strict_types=1);

namespace App\Tests\Unit\Presentation\Cli\Worker;

use App\Domain\Confirmation;
use App\Infrastructure\InMemory\InMemoryOrders;
use App\Infrastructure\InMemory\InMemoryTeletal;
use App\Infrastructure\InMemory\InMemoryTeletalStore;
use App\Presentation\Cli\Worker\Schedule;
use App\Tests\Support\Made;
use App\Tests\Support\TestClock;
use App\Tests\TestContainer;
use PHPUnit\Framework\TestCase;

/** Unit tests of the worker's schedule: what is due is done, and Teletál is not asked for two dishes at once. */
final class ScheduleTest extends TestCase
{
    public function testItFetchesTheMenusWhenDueAndLooksUpOneDishAtATime(): void
    {
        $container = TestContainer::create();
        $schedule = $container->get(Schedule::class);
        $clock = $container->get(TestClock::class);
        $store = $container->get(InMemoryTeletalStore::class);
        $teletal = $container->get(InMemoryTeletal::class);
        $container->get(InMemoryOrders::class)->add(new Confirmation('1001', [
            Made::line('2026-W52', 1, 'A1', 'Bean soup', 900),
            Made::line('2026-W52', 2, 'A1', 'Pea soup', 900),
        ]), $clock->now());

        $schedule->look();
        $first = $clock->now();
        self::assertEquals($first, $store->status()->lastFetchAt);
        self::assertSame(['2026-W52 1:A1'], $teletal->asked);

        $clock->pass(14);
        $schedule->look();
        $clock->pass(1);
        $schedule->look();
        // the look 14 seconds later asked for nothing: this one asks for the other dish
        self::assertSame(['2026-W52 1:A1', '2026-W52 2:A1'], $teletal->asked);
        self::assertEquals($first, $store->status()->lastFetchAt);
    }
}
