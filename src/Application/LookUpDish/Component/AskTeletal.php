<?php

declare(strict_types=1);

namespace App\Application\LookUpDish\Component;

use App\Application\LookUpDish\Data\LookedUp;
use App\Application\LookUpDish\Data\LookUpNext;
use App\Application\LookUpDish\Error\NothingToLookUp;
use App\Domain\OrderedDish;
use App\Domain\Orders;
use App\Domain\Teletal;
use App\Domain\TeletalDetails;
use App\Domain\TeletalDishNotFound;
use App\Domain\TeletalProblem;
use App\Domain\TeletalStore;
use App\Domain\Week;
use Psr\Clock\ClockInterface;

/**
 * One dish at a time, so Teletál gets a request now and then. What is known of a dish stays until there is something
 * better: a page gone, or without calories, replaces no details. Until its week is over, a dish without them is looked
 * up again each day.
 */
final readonly class AskTeletal
{
    private const string NEXT_DAY = '+1 day';
    private const string SOON = '+15 minutes';

    public function __construct(
        private Orders $orders,
        private Teletal $teletal,
        private TeletalStore $store,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(LookUpNext $next): LookedUp|NothingToLookUp
    {
        $now = $this->clock->now();
        $dish = $this->orders->toLookUp($now);
        if ($dish === null) {
            return new NothingToLookUp();
        }
        $over = $dish->key->week->isBefore(Week::from($now, 1)[0]);
        // the planner may have asked for it already
        $answer = $this->store->details($dish->key) ?? $this->store->oneAtATime(
            fn (): TeletalDetails|TeletalDishNotFound|TeletalProblem => $this->teletal->details($dish->key),
        );
        if ($answer instanceof TeletalProblem) {
            $this->orders->lookAgain($dish->key, $now->modify($over ? self::NEXT_DAY : self::SOON));

            return new LookedUp($dish->key, $answer);
        }
        $complete = $answer instanceof TeletalDetails && $answer->courses !== [];
        $this->orders->keepDish(
            $complete || $dish->details === null || $dish->details->courses === []
                ? new OrderedDish(
                    $dish->key,
                    $answer instanceof TeletalDetails ? $answer : null,
                    $answer instanceof TeletalDetails,
                )
                : $dish,
            $complete || $over ? null : $now->modify(self::NEXT_DAY),
        );

        return new LookedUp($dish->key);
    }
}
