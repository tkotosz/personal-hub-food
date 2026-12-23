<?php

declare(strict_types=1);

namespace App\Application\RecordOrder\Data;

use App\Domain\Confirmation;
use DateTimeImmutable;

/** What a confirmation says, understood. */
final readonly class ReadOrder
{
    public function __construct(public Confirmation $confirmation, public DateTimeImmutable $confirmedAt)
    {
    }
}
