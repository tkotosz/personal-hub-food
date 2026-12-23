<?php

declare(strict_types=1);

namespace App\Application\FetchMenus\Component;

use App\Application\FetchMenus\Data\FetchNow;
use App\Application\FetchMenus\Data\MenusFetched;
use App\Domain\Notice;
use App\Domain\Notices;
use App\Domain\Orders;
use App\Domain\Teletal;
use App\Domain\TeletalStore;
use App\Domain\Week;
use Psr\Clock\ClockInterface;

/**
 * This week's menu and the next four, only those new or changed. The last good menu of a week stays until a readable
 * one comes; the weeks over are dropped. A new week is told once, and nothing at the first fetch. The ordered dishes
 * of a week whose menu came are looked up again: a code may be another dish now.
 */
final readonly class ReadMenusNow
{
    private const int WEEKS = 5;

    public function __construct(
        private Teletal $teletal,
        private TeletalStore $store,
        private Orders $orders,
        private Notices $notices,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(FetchNow $fetch): MenusFetched
    {
        $now = $this->clock->now();
        $before = $this->store->status();
        $weeks = Week::from($now, self::WEEKS);
        $this->store->dropBefore($weeks[0]);
        $versions = [];
        foreach ($this->store->menus() as $menu) {
            $versions[$menu->week->asString()] = $menu->version;
        }
        $read = $this->teletal->menus($weeks, $versions);
        $new = [];
        $changed = [];
        foreach ($read->menus as $menu) {
            $isNew = !isset($versions[$menu->week->asString()]);
            foreach ($this->orders->dishes($menu->week, $menu->week) as $dish) {
                $this->orders->lookAgain($dish->key, $now);
            }
            $this->store->keepMenu($menu, $isNew && $before->lastSuccessAt !== null);
            $isNew ? $new[] = $menu->week->asString() : $changed[] = $menu->week->asString();
        }
        $status = $before->after($read->problem, $now);
        $this->store->saveStatus($status);
        $since = $status->failingForLong($now);
        if ($since !== null && $read->problem !== null) {
            $this->notices->tell(new Notice(
                'menus-failing:' . $since->format('U'),
                "Teletál's menus can't be read",
                "{$read->problem->message}. {$read->problem->whatToDo}",
                '/lunch',
            ));
        }

        return new MenusFetched($new, $changed, $read->problem);
    }
}
