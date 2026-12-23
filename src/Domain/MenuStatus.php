<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

/** How reading Teletál's menus goes: the last tries, what is wrong, and whether another one was asked for. */
final readonly class MenuStatus
{
    private const int EVERY_SECONDS = 86400;
    private const int AFTER_A_PROBLEM_SECONDS = 3600;
    /** a problem that lasts longer than this is told to the owner */
    private const int TELL_AFTER_SECONDS = 86400;

    public function __construct(
        public ?DateTimeImmutable $lastFetchAt = null,
        public ?DateTimeImmutable $lastSuccessAt = null,
        public ?DateTimeImmutable $failingSince = null,
        public ?TeletalProblem $problem = null,
        public bool $asked = false,
    ) {
    }

    public function isDueAt(DateTimeImmutable $now): bool
    {
        $wait = $this->problem === null ? self::EVERY_SECONDS : self::AFTER_A_PROBLEM_SECONDS;

        return $this->asked
            || $this->lastFetchAt === null
            || $now->getTimestamp() - $this->lastFetchAt->getTimestamp() >= $wait;
    }

    /** After a fetch: what went wrong, if anything. */
    public function after(?TeletalProblem $problem, DateTimeImmutable $now): self
    {
        return $problem === null
            ? new self($now, $now)
            : new self($now, $this->lastSuccessAt, $this->failingSince ?? $now, $problem);
    }

    /** Since when it fails, when that is long enough to tell the owner. */
    public function failingForLong(DateTimeImmutable $now): ?DateTimeImmutable
    {
        return $this->failingSince !== null
            && $now->getTimestamp() - $this->failingSince->getTimestamp() >= self::TELL_AFTER_SECONDS
            ? $this->failingSince
            : null;
    }
}
