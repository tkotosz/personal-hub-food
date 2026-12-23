<?php

declare(strict_types=1);

namespace App\Tests;

use App\Domain\CalorieGoals;
use App\Domain\Foods;
use App\Domain\Meals;
use App\Domain\Notices;
use App\Domain\Orders;
use App\Domain\Teletal;
use App\Domain\TeletalStore;
use App\Infrastructure\InMemory\InMemoryCalorieGoals;
use App\Infrastructure\InMemory\InMemoryFoods;
use App\Infrastructure\InMemory\InMemoryMeals;
use App\Infrastructure\InMemory\InMemoryNotices;
use App\Infrastructure\InMemory\InMemoryOrders;
use App\Infrastructure\InMemory\InMemoryTeletal;
use App\Infrastructure\InMemory\InMemoryTeletalStore;
use App\Tests\Support\TestClock;
use PDO;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Tkotosz\Container\Container;
use Turnout\Kernel;
use Turnout\Trace\Traces;

/**
 * The application's own container (config/services.php, as the kernel boots it) with the in-memory
 * adapters in place of PostgreSQL and Teletál, a clock the tests move, and an SQLite database in memory
 * with the service's tables for what reads the database directly (health, metrics): what the
 * application tests (Behat calls `create()` for each scenario, behat.php), the port tests and the
 * end-to-end tests run on. No broker: nothing here sends events.
 */
final class TestContainer
{
    private function __construct()
    {
    }

    /** @param array<string, string|object|null> $services more to put in place (a port test's stand-ins) */
    public static function create(array $services = []): Container
    {
        return self::kernel($services)->container();
    }

    /** @param array<string, string|object|null> $services */
    public static function kernel(array $services = []): Kernel
    {
        $teletal = new InMemoryTeletal();
        $store = new InMemoryTeletalStore();
        $orders = new InMemoryOrders();
        $notices = new InMemoryNotices();
        $clock = new TestClock();

        return Kernel::boot(dirname(__DIR__), [
            InMemoryTeletal::class => $teletal,
            Teletal::class => $teletal,
            InMemoryTeletalStore::class => $store,
            TeletalStore::class => $store,
            InMemoryOrders::class => $orders,
            Orders::class => $orders,
            Foods::class => new InMemoryFoods(),
            Meals::class => new InMemoryMeals(),
            CalorieGoals::class => new InMemoryCalorieGoals(),
            InMemoryNotices::class => $notices,
            Notices::class => $notices,
            TestClock::class => $clock,
            ClockInterface::class => $clock,
            PDO::class => self::database(),
            // what the service logs, kept out of the tests' output
            LoggerInterface::class => new NullLogger(),
            // no runs kept: a test's failures are its own output
            Traces::class => null,
            ...$services,
        ]);
    }

    /** SQLite in memory with the tables the health and metrics endpoints read. */
    public static function database(): PDO
    {
        $pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('CREATE TABLE orders (id TEXT PRIMARY KEY)');
        $pdo->exec('CREATE TABLE ordered_dishes (look_up_at TEXT)');
        $pdo->exec('CREATE TABLE menu_status (problem TEXT)');
        $pdo->exec('CREATE TABLE outbox (id TEXT PRIMARY KEY)');

        return $pdo;
    }
}
