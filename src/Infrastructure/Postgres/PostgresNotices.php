<?php

declare(strict_types=1);

namespace App\Infrastructure\Postgres;

use App\Domain\Notice;
use App\Domain\Notices;
use Tkotosz\CloudEventsOutbox\EventRecorder;

/**
 * The owner told through the notifier (personal-hub `contract/notifications.md`): a `food.notification.requested`
 * event in the outbox. The notifier sends one with the same key once.
 */
final readonly class PostgresNotices implements Notices
{
    public function __construct(private EventRecorder $events, private Transaction $transaction)
    {
    }

    public function tell(Notice $notice): void
    {
        $this->transaction->run(fn () => $this->events->record('food.notification.requested', 'teletal', [
            'dedupeKey' => $notice->key,
            'title' => $notice->title,
            'text' => mb_strimwidth($notice->text, 0, 300, '…'),
            'link' => $notice->link,
            'urgency' => 'normal',
        ]), 'The notice could not be recorded');
    }
}
