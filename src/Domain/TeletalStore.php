<?php

declare(strict_types=1);

namespace App\Domain;

use RuntimeException;

/**
 * Where Teletál's menus are kept, and the details asked for so far, until their week is over. It can be down, as a
 * database can: that throws.
 */
interface TeletalStore
{
    /**
     * Every menu kept, by week.
     *
     * @return list<TeletalMenu>
     * @throws RuntimeException the store is down
     */
    public function menus(): array;

    /** @throws RuntimeException the store is down */
    public function menu(Week $week): ?TeletalMenu;

    /**
     * Keeps a menu in place of the week's last one. The week's details go: another dish may have a code now.
     *
     * @param bool $tell whether the hub is told of it (a week's first menu)
     * @throws RuntimeException the store is down
     */
    public function keepMenu(TeletalMenu $menu, bool $tell): void;

    /**
     * Drops the menus and details of the weeks before this one.
     *
     * @throws RuntimeException the store is down
     */
    public function dropBefore(Week $week): void;

    /** @throws RuntimeException the store is down */
    public function details(DishKey $dish): ?TeletalDetails;

    /** @throws RuntimeException the store is down */
    public function keepDetails(DishKey $dish, TeletalDetails $details): void;

    /** @throws RuntimeException the store is down */
    public function status(): MenuStatus;

    /** @throws RuntimeException the store is down */
    public function saveStatus(MenuStatus $status): void;

    /**
     * Asks for a fetch, which the worker then makes.
     *
     * @throws RuntimeException the store is down
     */
    public function askFetch(): void;

    /**
     * Runs this alone: another call, from any request, waits until it is done. So Teletál is asked for one dish at a
     * time, whoever asks.
     *
     * @template T
     * @param callable(): T $ask
     * @return T
     * @throws RuntimeException the store is down
     */
    public function oneAtATime(callable $ask): mixed;
}
