<?php

declare(strict_types=1);

namespace App\Domain;

/** What an amount of food holds: calories, and grams as far as they are known (null is unknown, never none). */
final readonly class FoodValues
{
    private const float MOST_KCAL = 20000;
    private const float MOST_GRAMS = 2000;

    public function __construct(
        public float $kcal,
        public ?float $protein = null,
        public ?float $carbohydrate = null,
        public ?float $fat = null,
    ) {
    }

    /** Whether somebody can have measured this: a slip of the keyboard is not kept. */
    public function arePossible(): bool
    {
        return $this->kcal >= 0 && $this->kcal <= self::MOST_KCAL && array_all(
            [$this->protein, $this->carbohydrate, $this->fat],
            static fn (?float $grams): bool => $grams === null || ($grams >= 0 && $grams <= self::MOST_GRAMS),
        );
    }

    public function times(float $factor): self
    {
        $of = static fn (?float $grams): ?float => $grams === null ? null : round($grams * $factor, 1);

        return new self(
            round($this->kcal * $factor, 1),
            $of($this->protein),
            $of($this->carbohydrate),
            $of($this->fat),
        );
    }
}
