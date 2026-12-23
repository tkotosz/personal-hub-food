<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * A dish that was ordered, with what is known of it: its details, that Teletál has no dish with this code on this day
 * (`exists` is false), or nothing yet (`details` is null). Kept for good, also when Teletál no longer has it.
 */
final readonly class OrderedDish
{
    public function __construct(public DishKey $key, public ?TeletalDetails $details = null, public bool $exists = true)
    {
    }
}
