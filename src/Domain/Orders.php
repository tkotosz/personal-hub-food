<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;
use RuntimeException;

/** Where the orders are kept, and the ordered dishes with their details, for good. It can be down: that throws. */
interface Orders
{
    /**
     * Keeps an order, tells of it, and has its dishes looked up from now on. An order with a number kept before
     * changes nothing.
     *
     * @return bool whether it is a new one
     * @throws RuntimeException the store is down
     */
    public function add(Confirmation $confirmation, DateTimeImmutable $orderedAt): bool;

    /**
     * The lines of every order, of these weeks, in the order they were made.
     *
     * @return list<OrderLine>
     * @throws RuntimeException the store is down
     */
    public function lines(Week $from, Week $through): array;

    /**
     * The dishes ordered for these weeks.
     *
     * @return list<OrderedDish>
     * @throws RuntimeException the store is down
     */
    public function dishes(Week $from, Week $through): array;

    /**
     * The dish to look up next: the newest week first, so this week's come before older ones.
     *
     * @throws RuntimeException the store is down
     */
    public function toLookUp(DateTimeImmutable $now): ?OrderedDish;

    /**
     * Keeps what was found, in place of what was known.
     *
     * @param ?DateTimeImmutable $again when to look once more; never, when null
     * @throws RuntimeException the store is down
     */
    public function keepDish(OrderedDish $dish, ?DateTimeImmutable $again): void;

    /**
     * Has a dish looked up again later; what was known of it stays.
     *
     * @throws RuntimeException the store is down
     */
    public function lookAgain(DishKey $dish, DateTimeImmutable $at): void;
}
