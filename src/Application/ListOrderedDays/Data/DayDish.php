<?php

declare(strict_types=1);

namespace App\Application\ListOrderedDays\Data;

use App\Domain\OrderedDish;

/**
 * A dish that comes on a day, and how many portions of it. When it comes with a menu ordered for the whole week, `menu`
 * is that menu's name, and the price is the day's equal share of the week's.
 */
final readonly class DayDish
{
    public function __construct(
        public OrderedDish $dish,
        public string $name,
        public ?string $menu,
        public int $quantity,
        public int $price,
    ) {
    }
}
