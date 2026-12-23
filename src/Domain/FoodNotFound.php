<?php

declare(strict_types=1);

namespace App\Domain;

use Turnout\Pipeline\DomainError;

/** There is no such food. */
final readonly class FoodNotFound implements DomainError
{
}
