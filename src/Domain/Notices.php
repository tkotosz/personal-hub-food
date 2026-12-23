<?php

declare(strict_types=1);

namespace App\Domain;

use RuntimeException;

/** Tells the owner, on their devices, of something only they can sort out. */
interface Notices
{
    /**
     * A notice with a key that was told before is not told again.
     *
     * @throws RuntimeException it could not be passed on
     */
    public function tell(Notice $notice): void;
}
