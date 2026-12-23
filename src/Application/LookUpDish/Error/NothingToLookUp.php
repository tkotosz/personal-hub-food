<?php

declare(strict_types=1);

namespace App\Application\LookUpDish\Error;

use Turnout\Pipeline\DomainError;

/** No ordered dish is due. */
final readonly class NothingToLookUp implements DomainError
{
}
