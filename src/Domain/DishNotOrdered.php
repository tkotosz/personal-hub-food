<?php

declare(strict_types=1);

namespace App\Domain;

use Turnout\Pipeline\DomainError;

/** No such dish was ordered for that day. */
final readonly class DishNotOrdered implements DomainError
{
}
