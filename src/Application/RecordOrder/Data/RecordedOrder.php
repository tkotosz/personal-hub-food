<?php

declare(strict_types=1);

namespace App\Application\RecordOrder\Data;

use App\Domain\Confirmation;

/** The order is kept; `new` is false when it was before. */
final readonly class RecordedOrder
{
    public function __construct(public Confirmation $confirmation, public bool $new)
    {
    }
}
