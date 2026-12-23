<?php

declare(strict_types=1);

namespace App\Application\SaveFood\Data;

use App\Domain\FoodUnit;
use App\Domain\FoodValues;

/** A food as the owner tells it: a new one, or with its id one to correct. */
final readonly class FoodEntry
{
    /** @param list<string> $otherNames */
    public function __construct(
        public ?string $id,
        public string $name,
        public array $otherNames,
        public FoodUnit $unit,
        public FoodValues $values,
        public string $source,
    ) {
    }
}
