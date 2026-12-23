<?php

declare(strict_types=1);

namespace App\Application\ShowMenuStatus\Component;

use App\Application\ShowMenuStatus\Data\MenuStatusQuery;
use App\Domain\MenuStatus;
use App\Domain\TeletalStore;

/** The store can be down: that throws. */
final readonly class ReadStatus
{
    public function __construct(private TeletalStore $store)
    {
    }

    public function __invoke(MenuStatusQuery $query): MenuStatus
    {
        return $this->store->status();
    }
}
