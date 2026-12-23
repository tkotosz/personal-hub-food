<?php

declare(strict_types=1);

namespace App\Application\LookUpDish\Data;

use App\Domain\DishKey;
use App\Domain\TeletalProblem;

/** A dish was looked up; the problem says why nothing came of it. */
final readonly class LookedUp
{
    public function __construct(public DishKey $dish, public ?TeletalProblem $problem = null)
    {
    }
}
