<?php

declare(strict_types=1);

namespace App\Presentation\Http\Operations;

use PDO;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Http\Respond;
use Turnout\Http\Routing\Matched;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

/**
 * GET /metrics (personal-hub contract): Prometheus text, metric names `food_…`, read from the
 * database at each scrape: the events waiting in the outbox (an outbox that does not drain means
 * the worker or the broker is down; the platform's alert reads it), the orders kept, the ordered
 * dishes still to be looked up, and whether reading Teletál's menus fails.
 */
final readonly class MetricsEndpoint
{
    public function __construct(private PDO $pdo, private Respond $respond)
    {
    }

    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Metrics endpoint')
            ->pipe(Route::get('/metrics'))
            ->pipe(fn (Matched $matched): ResponseInterface => $this->respond
                ->text(200, $this->text())
                ->withHeader('content-type', 'text/plain; version=0.0.4; charset=utf-8'));
    }

    private function text(): string
    {
        return implode("\n", [
            '# HELP food_outbox_pending Events recorded and not yet sent to the broker.',
            '# TYPE food_outbox_pending gauge',
            'food_outbox_pending ' . $this->count('outbox'),
            '# HELP food_orders Orders kept.',
            '# TYPE food_orders gauge',
            'food_orders ' . $this->count('orders'),
            '# HELP food_dishes_to_look_up Ordered dishes waiting to be looked up at Teletál.',
            '# TYPE food_dishes_to_look_up gauge',
            'food_dishes_to_look_up ' . $this->count('ordered_dishes WHERE look_up_at IS NOT NULL'),
            '# HELP food_menus_failing Whether the last look at Teletál\'s menus failed (1) or not (0).',
            '# TYPE food_menus_failing gauge',
            'food_menus_failing ' . $this->count('menu_status WHERE problem IS NOT NULL'),
        ]) . "\n";
    }

    /**
     * phpcs:ignore
     * @param 'outbox'|'orders'|'ordered_dishes WHERE look_up_at IS NOT NULL'|'menu_status WHERE problem IS NOT NULL' $table
     */
    private function count(string $table): int
    {
        $count = $this->pdo->query("SELECT COUNT(*) FROM $table");

        return $count === false ? 0 : (int) $count->fetchColumn();
    }
}
