<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\AskMenus\AskMenus;
use App\Application\AskMenus\Data\MenusWish;
use App\Application\FetchMenus\Data\FetchNow;
use App\Application\FetchMenus\Data\MenusFetched;
use App\Application\FetchMenus\FetchMenus;
use App\Application\ListTeletalMenus\Data\TeletalMenus;
use App\Application\ListTeletalMenus\Data\TeletalMenusQuery;
use App\Application\ListTeletalMenus\ListTeletalMenus;
use App\Application\ShowMenuStatus\Data\MenuStatusQuery;
use App\Application\ShowMenuStatus\ShowMenuStatus;
use App\Domain\MenuStatus;
use App\Domain\TeletalDish;
use App\Domain\TeletalDishType;
use App\Domain\TeletalMenu;
use App\Domain\TeletalProblem;
use App\Domain\Week;
use App\Infrastructure\InMemory\InMemoryTeletal;
use App\Infrastructure\InMemory\InMemoryTeletalStore;
use App\Tests\Support\TestClock;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps about Teletál's menus, shared by several features: FetchMenus, AskMenus, ListTeletalMenus, ShowMenuStatus. */
final class MenusContext implements Context
{
    /** how many weeks were told before the fetch the scenario is about */
    private int $before = 0;

    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly InMemoryTeletalStore $store,
        private readonly InMemoryTeletal $teletal,
        private readonly TestClock $clock,
    ) {
    }

    #[Given('Teletál has published the menu of :week with :dish')]
    public function hasPublished(string $week, string $dish): void
    {
        $of = Week::parse($week);
        Assert::notNull($of);
        $this->teletal->published[$week] = new TeletalMenu($of, "\"$dish\"", [
            new TeletalDish(1, 'L1', $dish, true, 1000, 'Soups', 'Soups', TeletalDishType::Soup),
        ]);
    }

    #[Given('Teletál is down')]
    public function isDown(): void
    {
        $this->teletal->problem = new TeletalProblem('Teletál did not answer', 'Wait.');
    }

    #[Given('Teletál is up again')]
    public function isUpAgain(): void
    {
        $this->teletal->problem = null;
    }

    #[Given("Teletál's menus were fetched")]
    public function wereFetched(): void
    {
        $this->areFetched();
    }

    #[When("Teletál's menus are fetched")]
    public function areFetched(): void
    {
        $this->before = count($this->store->told);
        Assert::isInstanceOf($this->pipelines->run(FetchMenus::class, new FetchNow()), MenusFetched::class);
    }

    #[When("Teletál's menus are fetched the next day")]
    public function areFetchedTheNextDay(): void
    {
        $this->clock->pass(86400);
        $this->areFetched();
    }

    #[When('the owner asks for the menus')]
    public function ownerAsks(): void
    {
        Assert::isInstanceOf($this->pipelines->run(AskMenus::class, new MenusWish()), MenuStatus::class);
    }

    #[When('/^(\d+) (minute|hour|day)s? passed$/')]
    public function timePassed(int $many, string $unit): void
    {
        $this->clock->pass($many * match ($unit) {
            'minute' => 60,
            'hour' => 3600,
            default => 86400,
        });
    }

    #[Then('the menus are :menus')]
    public function menusAre(string $menus): void
    {
        $kept = $this->pipelines->run(ListTeletalMenus::class, new TeletalMenusQuery());
        Assert::isInstanceOf($kept, TeletalMenus::class);
        Assert::same(implode(', ', array_map(
            static fn (TeletalMenu $menu): string => "{$menu->week->asString()}: {$menu->dishes[0]->name}",
            $kept->menus,
        )), $menus);
    }

    #[Then('/^a fetch (is|is not) due$/')]
    public function fetchIsDue(string $is): void
    {
        Assert::same($this->status()->isDueAt($this->clock->now()), $is === 'is');
    }

    #[Then('reading the menus has the problem :message')]
    public function hasTheProblem(string $message): void
    {
        Assert::same($this->status()->problem?->message, $message);
    }

    #[Then('the menu of :week is told')]
    public function isTold(string $week): void
    {
        Assert::same(array_slice($this->store->told, $this->before), [$week]);
    }

    #[Then('no new menu is told')]
    public function nothingIsTold(): void
    {
        Assert::count($this->store->told, $this->before);
    }

    private function status(): MenuStatus
    {
        $status = $this->pipelines->run(ShowMenuStatus::class, new MenuStatusQuery());
        Assert::isInstanceOf($status, MenuStatus::class);

        return $status;
    }
}
