<?php

declare(strict_types=1);

namespace App\Domain;

use Turnout\Pipeline\DomainError;

/** There is no such usual meal. */
final readonly class UsualMealNotFound implements DomainError
{
}
