<?php

declare(strict_types=1);

namespace App\Application\LookUpDish;

use App\Application\LookUpDish\Component\AskTeletal;
use App\Application\LookUpDish\Data\LookedUp;
use App\Application\LookUpDish\Data\LookUpNext;
use App\Application\LookUpDish\Error\NothingToLookUp;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: the details of one ordered dish asked of Teletál and kept for good. */
final readonly class LookUpDish
{
    /** @return Pipeline<LookUpNext, LookedUp, NothingToLookUp|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(LookUpNext::class, 'Look up dish')->pipe(AskTeletal::class);
    }
}
