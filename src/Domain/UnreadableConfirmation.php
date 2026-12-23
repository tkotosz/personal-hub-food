<?php

declare(strict_types=1);

namespace App\Domain;

use Turnout\Pipeline\DomainError;

/**
 * A text that is no confirmation of an order, or one not understood in full. The reason never quotes the text: it has
 * the owner's address in it.
 */
final readonly class UnreadableConfirmation implements DomainError
{
    public function __construct(public string $reason)
    {
    }
}
