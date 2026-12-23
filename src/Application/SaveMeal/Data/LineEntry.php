<?php

declare(strict_types=1);

namespace App\Application\SaveMeal\Data;

use App\Domain\Day;
use App\Domain\FoodValues;

/**
 * One thing eaten, told in one of four ways: a food of the table and how much of it; a usual meal; a dish ordered from
 * Teletál, by its code and the day it came (the meal's own when null); or a name and its values, for something eaten
 * once. Of a usual meal and of a dish the amount is portions, one when it is null.
 */
final readonly class LineEntry
{
    public function __construct(
        public ?float $amount = null,
        public ?string $foodId = null,
        public ?string $usualMealId = null,
        public ?string $dishCode = null,
        public ?Day $dishDay = null,
        public string $name = '',
        public ?FoodValues $values = null,
    ) {
    }
}
