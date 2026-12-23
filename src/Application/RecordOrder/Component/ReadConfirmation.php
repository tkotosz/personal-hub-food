<?php

declare(strict_types=1);

namespace App\Application\RecordOrder\Component;

use App\Application\RecordOrder\Data\ConfirmedOrder;
use App\Application\RecordOrder\Data\ReadOrder;
use App\Domain\Confirmations;
use App\Domain\Notice;
use App\Domain\Notices;
use App\Domain\UnreadableConfirmation;

/** An order that can't be read in full is told to the owner: it is missing until somebody looks into it. */
final readonly class ReadConfirmation
{
    public function __construct(private Confirmations $confirmations, private Notices $notices)
    {
    }

    public function __invoke(ConfirmedOrder $order): ReadOrder|UnreadableConfirmation
    {
        $read = $this->confirmations->read($order->text);
        if ($read instanceof UnreadableConfirmation) {
            $this->notices->tell(new Notice(
                'order-unreadable:' . hash('sha256', $order->text),
                "A Teletál order can't be read",
                "$read->reason. The order of {$order->confirmedAt->format('Y-m-d')} is not kept.",
                '/mail',
            ));

            return $read;
        }

        return new ReadOrder($read, $order->confirmedAt);
    }
}
