<?php

declare(strict_types=1);

namespace App\Domain;

use Turnout\Pipeline\DomainError;

/** Another food, or another usual meal, has this name already. */
final readonly class NameTaken implements DomainError
{
    public function __construct(public string $name, public string $id)
    {
    }
}
