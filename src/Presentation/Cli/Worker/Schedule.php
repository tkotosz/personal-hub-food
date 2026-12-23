<?php

declare(strict_types=1);

namespace App\Presentation\Cli\Worker;

use App\Application\FetchMenus\Data\FetchNow;
use App\Application\FetchMenus\Data\MenusFetched;
use App\Application\FetchMenus\FetchMenus;
use App\Application\LookUpDish\Data\LookedUp;
use App\Application\LookUpDish\Data\LookUpNext;
use App\Application\LookUpDish\LookUpDish;
use App\Application\ShowMenuStatus\Data\MenuStatusQuery;
use App\Application\ShowMenuStatus\ShowMenuStatus;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipelines;

/**
 * The worker's schedule, looked at every few seconds: Teletál's menus fetched when they are due or were asked for, and
 * one ordered dish looked up, if one is due: so Teletál gets no more than one such request in 15 seconds. A problem
 * out there is no failed run: it is kept, and logged as a warning.
 */
final class Schedule
{
    private const int LOOK_EVERY_SECONDS = 15;

    private ?int $lastLook = null;

    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly ClockInterface $clock,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function look(): void
    {
        $now = $this->clock->now();
        if ($this->lastLook !== null && $now->getTimestamp() - $this->lastLook < self::LOOK_EVERY_SECONDS) {
            return;
        }
        $this->lastLook = $now->getTimestamp();
        $status = $this->pipelines->run(ShowMenuStatus::class, new MenuStatusQuery());
        if ($status instanceof BrokenPipe) {
            $this->broke($status);
        } elseif ($status->isDueAt($now)) {
            $fetched = $this->pipelines->run(FetchMenus::class, new FetchNow());
            $fetched instanceof BrokenPipe ? $this->broke($fetched) : $this->fetched($fetched);
        }
        $lookedUp = $this->pipelines->run(LookUpDish::class, new LookUpNext());
        if ($lookedUp instanceof BrokenPipe) {
            $this->broke($lookedUp);
        } elseif ($lookedUp instanceof LookedUp) {
            $this->lookedUp($lookedUp);
        }
    }

    private function fetched(MenusFetched $fetched): void
    {
        if ($fetched->problem !== null) {
            $this->logger->warning("Teletál's menus were not all read: {problem}", [
                'problem' => $fetched->problem->message,
            ]);
        }
        $this->logger->info("Teletál's menus fetched", ['new' => $fetched->new, 'changed' => $fetched->changed]);
    }

    private function lookedUp(LookedUp $lookedUp): void
    {
        $dish = ['dish' => $lookedUp->dish->asString()];
        if ($lookedUp->problem !== null) {
            $this->logger->warning('An ordered dish was not looked up: {problem}', [
                'problem' => $lookedUp->problem->message,
                ...$dish,
            ]);

            return;
        }
        $this->logger->info('An ordered dish looked up', $dish);
    }

    private function broke(BrokenPipe $broken): void
    {
        $this->logger->error('The schedule failed: {message}', [
            'message' => $broken->exception->getMessage(),
            'exception' => $broken->exception,
        ]);
    }
}
