<?php

declare(strict_types=1);

namespace App\Application\RecordOrder\Data;

use DateTimeImmutable;

/** The text in which Teletál confirmed an order, and when it did. */
final readonly class ConfirmedOrder
{
    public function __construct(public string $text, public DateTimeImmutable $confirmedAt)
    {
    }
}
