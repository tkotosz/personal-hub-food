<?php

declare(strict_types=1);

namespace App\Application\ShowTeletalDish\Component;

use App\Application\ShowTeletalDish\Data\DishQuery;
use App\Domain\DishKey;
use App\Domain\Teletal;
use App\Domain\TeletalDetails;
use App\Domain\TeletalDishNotFound;
use App\Domain\TeletalProblem;
use App\Domain\TeletalStore;
use App\Domain\Week;

/**
 * The details kept, or those Teletál gives now, which are kept then. Teletál is asked only for a dish that is on a menu
 * kept, and for one at a time. A problem is not kept: the next one who asks tries again. The store can be down: that
 * throws.
 */
final readonly class FindDetails
{
    public function __construct(private Teletal $teletal, private TeletalStore $store)
    {
    }

    public function __invoke(DishQuery $query): TeletalDetails|TeletalProblem|TeletalDishNotFound
    {
        $week = Week::parse($query->week);
        if ($week === null || $this->store->menu($week)?->has($query->day, $query->code) !== true) {
            return new TeletalDishNotFound();
        }

        $dish = new DishKey($week, $query->day, $query->code);

        return $this->store->details($dish)
            ?? $this->store->oneAtATime(fn (): TeletalDetails|TeletalProblem => $this->ask($dish));
    }

    private function ask(DishKey $dish): TeletalDetails|TeletalProblem
    {
        // another request may have asked for it while this one waited
        $kept = $this->store->details($dish);
        if ($kept !== null) {
            return $kept;
        }
        $details = $this->teletal->details($dish);
        if ($details instanceof TeletalDetails) {
            $this->store->keepDetails($dish, $details);
        }

        return $details instanceof TeletalDishNotFound
            ? new TeletalProblem('Teletál has no page for this dish now', 'Nothing: ask again later.')
            : $details;
    }
}
