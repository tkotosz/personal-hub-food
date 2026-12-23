<?php

declare(strict_types=1);

namespace App\Domain;

/** What a food is measured in, and so what its calories are for: 100 grams, a piece, or a portion. */
enum FoodUnit: string
{
    case Gram = 'gram';
    case Piece = 'piece';
    case Portion = 'portion';

    /** How much of it the values of a food are for. */
    public function basis(): float
    {
        return $this === self::Gram ? 100.0 : 1.0;
    }
}
