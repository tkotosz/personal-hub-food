<?php

declare(strict_types=1);

namespace App\Application\RecordOrder\Component;

use App\Application\RecordOrder\Data\ReadOrder;
use App\Application\RecordOrder\Data\RecordedOrder;
use App\Domain\Orders;

/** The store can be down: that throws. */
final readonly class KeepOrder
{
    public function __construct(private Orders $orders)
    {
    }

    public function __invoke(ReadOrder $order): RecordedOrder
    {
        return new RecordedOrder(
            $order->confirmation,
            $this->orders->add($order->confirmation, $order->confirmedAt),
        );
    }
}
