<?php

declare(strict_types=1);

namespace App\Domain;

/** What a portion holds, in grams, as far as it is known: null is unknown, never none. */
final readonly class Nutrition
{
    public function __construct(
        public ?float $fat = null,
        public ?float $saturates = null,
        public ?float $carbohydrate = null,
        public ?float $sugar = null,
        public ?float $fiber = null,
        public ?float $protein = null,
        public ?float $salt = null,
    ) {
    }

    /** What both hold together. What is not known of one is not known of the sum. */
    public function plus(self $other): self
    {
        return new self(
            self::add($this->fat, $other->fat),
            self::add($this->saturates, $other->saturates),
            self::add($this->carbohydrate, $other->carbohydrate),
            self::add($this->sugar, $other->sugar),
            self::add($this->fiber, $other->fiber),
            self::add($this->protein, $other->protein),
            self::add($this->salt, $other->salt),
        );
    }

    private static function add(?float $one, ?float $other): ?float
    {
        return $one === null || $other === null ? null : round($one + $other, 1);
    }
}
