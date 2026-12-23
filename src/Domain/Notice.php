<?php

declare(strict_types=1);

namespace App\Domain;

/** Something the owner is told on their devices, once: the key says what it is about. */
final readonly class Notice
{
    public function __construct(public string $key, public string $title, public string $text, public string $link)
    {
    }
}
