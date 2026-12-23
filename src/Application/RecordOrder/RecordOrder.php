<?php

declare(strict_types=1);

namespace App\Application\RecordOrder;

use App\Application\RecordOrder\Component\KeepOrder;
use App\Application\RecordOrder\Component\ReadConfirmation;
use App\Application\RecordOrder\Data\ConfirmedOrder;
use App\Application\RecordOrder\Data\RecordedOrder;
use App\Domain\UnreadableConfirmation;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: an order Teletál confirmed is kept, once. */
final readonly class RecordOrder
{
    /** @return Pipeline<ConfirmedOrder, RecordedOrder, UnreadableConfirmation|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ConfirmedOrder::class, 'Record order')
            ->pipe(ReadConfirmation::class)
            ->pipe(KeepOrder::class);
    }
}
