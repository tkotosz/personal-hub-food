<?php

declare(strict_types=1);

namespace App\Domain;

/** Why Teletál gave nothing usable (it did not answer, a menu can't be read), and what to do about it. */
final readonly class TeletalProblem
{
    public function __construct(public string $message, public string $whatToDo)
    {
    }
}
