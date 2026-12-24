<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Something eaten. A food keeps the values it was entered with; something eaten once has only a name and its values. A
 * dish ordered from Teletál is named by its day and code, and its values are Teletál's: null until they are known. A
 * usual meal is one line, with the values its foods had together when it was entered.
 */
final readonly class MealLine
{
    /** @param ?float $amount grams, pieces or portions (`unit`); null when only the values were told */
    public function __construct(
        public string $name,
        public ?FoodValues $values,
        public ?float $amount = null,
        public ?FoodUnit $unit = null,
        public ?string $foodId = null,
        public ?Day $dishDay = null,
        public ?string $dishCode = null,
        public ?string $usualMealId = null,
    ) {
    }

    /** So many portions of a dish that was ordered. */
    public static function ofDish(Day $day, string $code, string $name, float $portions, ?FoodValues $portion): self
    {
        return new self($name, $portion?->times($portions), $portions, FoodUnit::Portion, null, $day, $code);
    }
}
