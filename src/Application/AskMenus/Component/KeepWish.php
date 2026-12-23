<?php

declare(strict_types=1);

namespace App\Application\AskMenus\Component;

use App\Application\AskMenus\Data\MenusWish;
use App\Domain\MenuStatus;
use App\Domain\TeletalStore;

/** The wish kept for the worker, which looks for one every few seconds. */
final readonly class KeepWish
{
    public function __construct(private TeletalStore $store)
    {
    }

    public function __invoke(MenusWish $wish): MenuStatus
    {
        $this->store->askFetch();

        return $this->store->status();
    }
}
