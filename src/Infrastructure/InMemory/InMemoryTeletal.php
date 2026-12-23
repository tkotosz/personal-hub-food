<?php

declare(strict_types=1);

namespace App\Infrastructure\InMemory;

use App\Domain\DishKey;
use App\Domain\ReadMenus;
use App\Domain\Teletal;
use App\Domain\TeletalDetails;
use App\Domain\TeletalDishNotFound;
use App\Domain\TeletalMenu;
use App\Domain\TeletalProblem;
use App\Domain\Week;

/** Teletál in memory, for the application tests: the menus published, what is wrong there, and what it was asked for. */
final class InMemoryTeletal implements Teletal
{
    /** @var array<string, TeletalMenu> by week */
    public array $published = [];
    /** @var array<string, TeletalDetails> by `DishKey::asString()` */
    public array $dishes = [];
    public ?TeletalProblem $problem = null;
    /** @var list<string> the dishes asked for: `2027-W01 1:Q` */
    public array $asked = [];

    public function menus(array $weeks, array $versions): ReadMenus
    {
        $menus = [];
        foreach ($weeks as $week) {
            $menu = $this->published[$week->asString()] ?? null;
            if ($menu !== null && $menu->version !== ($versions[$week->asString()] ?? null)) {
                $menus[] = $menu;
            }
        }

        return new ReadMenus($this->problem === null ? $menus : [], $this->problem);
    }

    public function details(DishKey $dish): TeletalDetails|TeletalDishNotFound|TeletalProblem
    {
        $this->asked[] = $dish->asString();

        return $this->problem ?? $this->dishes[$dish->asString()] ?? new TeletalDishNotFound();
    }
}
