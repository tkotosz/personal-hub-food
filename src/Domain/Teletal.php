<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Teletál, a Hungarian meal delivery: the menu of each week, published as a spreadsheet, and its page for one dish.
 * Whatever goes wrong is a problem returned, not thrown.
 */
interface Teletal
{
    /**
     * The menus of these weeks that have another version than the known one. An unchanged one is not downloaded again,
     * and a week not published yet is just left out. One that can't be read keeps no other from being read.
     *
     * @param list<Week> $weeks
     * @param array<string, string> $versions the known versions, by week
     */
    public function menus(array $weeks, array $versions): ReadMenus;

    /**
     * The details of a dish of a week, a past one too, or that Teletál has none with this code on this day. It takes
     * Teletál seconds: ask only for a dish somebody looks at or ordered.
     */
    public function details(DishKey $dish): TeletalDetails|TeletalDishNotFound|TeletalProblem;
}
