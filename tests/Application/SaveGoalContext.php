<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ListFoodDays\Data\FoodDayList;
use App\Application\ListFoodDays\Data\FoodDaysQuery;
use App\Application\ListFoodDays\ListFoodDays;
use App\Application\SaveGoal\Data\GoalEntry;
use App\Application\SaveGoal\SaveGoal;
use App\Application\Shared\Data\FoodDay;
use App\Domain\InvalidValue;
use App\Tests\Support\Made;
use App\Tests\Support\TestClock;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of features/save_goal.feature. */
final class SaveGoalContext implements Context
{
    private ?object $saved = null;

    public function __construct(private readonly Pipelines $pipelines, private readonly TestClock $clock)
    {
    }

    #[When('I set the goal to :calories calories')]
    public function set(int $calories): void
    {
        $this->saved = $this->pipelines->run(SaveGoal::class, new GoalEntry($calories));
        if ($this->saved instanceof FoodDay) {
            Assert::same($this->saved->goal, $calories);
        }
    }

    #[When(':days days later I set the goal to :calories calories')]
    public function setLater(int $days, int $calories): void
    {
        $this->clock->pass($days * 86_400);
        $this->set($calories);
    }

    #[Then('the goal is refused')]
    public function isRefused(): void
    {
        Assert::eq($this->saved, new InvalidValue('calories'));
    }

    #[Then('the goals from :from through :through are :goals')]
    public function goalsAre(string $from, string $through, string $goals): void
    {
        $days = $this->pipelines->run(ListFoodDays::class, new FoodDaysQuery(Made::day($from), Made::day($through)));
        Assert::isInstanceOf($days, FoodDayList::class);
        Assert::same(implode(', ', array_map(static fn (FoodDay $day): int => $day->goal, $days->days)), $goals);
    }
}
