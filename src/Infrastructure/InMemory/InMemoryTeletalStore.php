<?php

declare(strict_types=1);

namespace App\Infrastructure\InMemory;

use App\Domain\DishKey;
use App\Domain\MenuStatus;
use App\Domain\TeletalDetails;
use App\Domain\TeletalMenu;
use App\Domain\TeletalStore;
use App\Domain\Week;

/** Teletál's menus and details in memory, for the application tests. */
final class InMemoryTeletalStore implements TeletalStore
{
    /** @var array<string, TeletalMenu> by week */
    private array $menus = [];
    /** @var array<string, array<string, TeletalDetails>> by week, then by dish */
    private array $details = [];
    private MenuStatus $status;
    /** @var list<string> the weeks the hub was told of */
    public array $told = [];

    public function __construct()
    {
        $this->status = new MenuStatus();
    }

    public function menus(): array
    {
        ksort($this->menus);

        return array_values($this->menus);
    }

    public function menu(Week $week): ?TeletalMenu
    {
        return $this->menus[$week->asString()] ?? null;
    }

    public function keepMenu(TeletalMenu $menu, bool $tell): void
    {
        if ($tell) {
            $this->told[] = $menu->week->asString();
        }
        $this->menus[$menu->week->asString()] = $menu;
        unset($this->details[$menu->week->asString()]);
    }

    public function dropBefore(Week $week): void
    {
        $stays = static fn (string $kept): bool => $kept >= $week->asString();
        $this->menus = array_filter($this->menus, $stays, ARRAY_FILTER_USE_KEY);
        $this->details = array_filter($this->details, $stays, ARRAY_FILTER_USE_KEY);
    }

    public function details(DishKey $dish): ?TeletalDetails
    {
        return $this->details[$dish->week->asString()][$dish->asString()] ?? null;
    }

    public function keepDetails(DishKey $dish, TeletalDetails $details): void
    {
        $this->details[$dish->week->asString()][$dish->asString()] = $details;
    }

    public function status(): MenuStatus
    {
        return $this->status;
    }

    public function saveStatus(MenuStatus $status): void
    {
        $this->status = $status;
    }

    public function askFetch(): void
    {
        $status = $this->status;
        $this->status = new MenuStatus(
            $status->lastFetchAt,
            $status->lastSuccessAt,
            $status->failingSince,
            $status->problem,
            true,
        );
    }

    public function oneAtATime(callable $ask): mixed
    {
        return $ask();
    }
}
