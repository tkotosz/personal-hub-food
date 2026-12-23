<?php

declare(strict_types=1);

namespace App\Application\FetchMenus\Data;

use App\Domain\TeletalProblem;

/** What a fetch brought: the weeks whose menu is new, those whose menu changed, and what went wrong. */
final readonly class MenusFetched
{
    /**
     * @param list<string> $new
     * @param list<string> $changed
     */
    public function __construct(public array $new, public array $changed, public ?TeletalProblem $problem)
    {
    }
}
