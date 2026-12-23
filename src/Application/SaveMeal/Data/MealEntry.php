<?php

declare(strict_types=1);

namespace App\Application\SaveMeal\Data;

use App\Domain\Day;
use App\Domain\MealKind;

/**
 * What the owner tells of a meal. It takes the place of what was known of it, or is added to it (`add`). No lines:
 * nothing was eaten.
 */
final readonly class MealEntry
{
    /** @param list<LineEntry> $lines */
    public function __construct(public Day $day, public MealKind $kind, public array $lines, public bool $add = false)
    {
    }
}
