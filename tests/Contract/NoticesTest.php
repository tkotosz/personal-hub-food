<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Domain\Notice;
use App\Domain\Notices;
use App\Infrastructure\InMemory\InMemoryNotices;
use App\Infrastructure\Postgres\PostgresNotices;
use App\Infrastructure\Postgres\Transaction;
use App\Tests\Support\PostgresSchema;
use PDO;
use PHPUnit\Framework\TestCase;
use Tkotosz\CloudEventsOutbox\EventRecorder;
use Tkotosz\CloudEventsOutbox\Pdo\PdoOutbox;

use function Safe\json_decode;

/** A contract test: a notice is told once by its key; in PostgreSQL the notifier drops the repeated one. */
final class NoticesTest extends TestCase
{
    public function testInMemoryAKeyIsToldOnce(): void
    {
        $notices = new InMemoryNotices();
        self::tellTwice($notices);

        self::assertCount(1, $notices->told);
    }

    public function testInPostgreSqlTheNotifiersEventCarriesTheKey(): void
    {
        $schema = PostgresSchema::create();
        try {
            $events = new EventRecorder(new PdoOutbox($schema->pdo), 'food');
            self::tellTwice(new PostgresNotices($events, new Transaction($schema->pdo)));
            $query = $schema->pdo->query('SELECT event FROM outbox');
            self::assertNotFalse($query);
            $keys = [];
            foreach ($query->fetchAll(PDO::FETCH_COLUMN) as $json) {
                self::assertIsString($json);
                $event = json_decode($json, true);
                self::assertIsArray($event);
                self::assertSame('food.notification.requested', $event['type'] ?? null);
                self::assertIsArray($event['data'] ?? null);
                self::assertSame('Something is wrong', $event['data']['title'] ?? null);
                self::assertSame('/lunch', $event['data']['link'] ?? null);
                self::assertLessThanOrEqual(300, mb_strlen(self::text($event['data'])));
                $keys[] = $event['data']['dedupeKey'] ?? null;
            }
            self::assertSame(['a', 'a'], $keys);
        } finally {
            $schema->drop();
        }
    }

    private static function tellTwice(Notices $notices): void
    {
        $notices->tell(new Notice('a', 'Something is wrong', str_repeat('Look. ', 80), '/lunch'));
        $notices->tell(new Notice('a', 'Something is wrong', 'Look again.', '/lunch'));
    }

    /** @param array<mixed> $data */
    private static function text(array $data): string
    {
        return is_string($data['text'] ?? null) ? $data['text'] : '';
    }
}
