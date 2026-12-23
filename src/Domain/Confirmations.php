<?php

declare(strict_types=1);

namespace App\Domain;

/** Reads the text in which Teletál confirms an order. */
interface Confirmations
{
    /** All of it, or why not: a line that is not understood, or a total its lines don't add up to. */
    public function read(string $text): Confirmation|UnreadableConfirmation;
}
