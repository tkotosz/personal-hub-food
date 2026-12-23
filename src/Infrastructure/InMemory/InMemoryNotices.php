<?php

declare(strict_types=1);

namespace App\Infrastructure\InMemory;

use App\Domain\Notice;
use App\Domain\Notices;

/** What the owner was told, in memory, for the tests: each key once, as the notifier does. */
final class InMemoryNotices implements Notices
{
    /** @var array<string, Notice> by key */
    public array $told = [];

    public function tell(Notice $notice): void
    {
        $this->told[$notice->key] ??= $notice;
    }
}
