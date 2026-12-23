<?php

declare(strict_types=1);

namespace App\Domain;

use Turnout\Pipeline\DomainError;

/** Teletál has no such dish in that week and on that day, or its menu of that week is not kept. */
final readonly class TeletalDishNotFound implements DomainError
{
}
