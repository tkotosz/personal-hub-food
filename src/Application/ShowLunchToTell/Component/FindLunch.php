<?php

declare(strict_types=1);

namespace App\Application\ShowLunchToTell\Component;

use App\Application\ListOrderedDays\Component\PutOnDays;
use App\Application\ListOrderedDays\Data\OrderedDaysQuery;
use App\Application\Shared\FoodDays;
use App\Application\ShowLunchToTell\Data\LunchToTell;
use App\Application\ShowLunchToTell\Data\LunchToTellQuery;
use App\Domain\MealKind;

/** The stores can be down: that throws. */
final readonly class FindLunch
{
    public function __construct(private FoodDays $days, private PutOnDays $ordered)
    {
    }

    public function __invoke(LunchToTellQuery $query): LunchToTell
    {
        $today = $this->days->today();

        return new LunchToTell($this->days->of($today)->meal(MealKind::Lunch) === null
            ? ($this->ordered)(new OrderedDaysQuery($today, $today))->days[0] ?? null
            : null);
    }
}
