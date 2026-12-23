<?php

declare(strict_types=1);

namespace App\Tests\EndToEnd;

use App\Tests\Support\Made;
use App\Tests\Support\Mails;
use App\Tests\TestContainer;
use PHPUnit\Framework\TestCase;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;

use function Safe\json_encode;
use function Safe\preg_match;

/**
 * End to end, a few on purpose: the service booted as `public/index.php` boots it, its middleware
 * included, on the test container's stores.
 */
final class ApplicationTest extends TestCase
{
    public function testTheContractsEndpointsAnswer(): void
    {
        $kernel = TestContainer::kernel();

        $health = $kernel->handle(Requests::get('/health'));
        $metrics = (string) $kernel->handle(Requests::get('/metrics'))->getBody();
        $tools = $kernel->handle(Requests::get('/mcp-tools/admin.graphql'));

        self::assertSame(['status' => 'ok', 'checks' => ['database' => 'ok']], Responses::json($health));
        self::assertStringContainsString("food_outbox_pending 0\n", $metrics);
        self::assertStringContainsString("food_orders 0\n", $metrics);
        self::assertStringContainsString("food_dishes_to_look_up 0\n", $metrics);
        self::assertStringContainsString("food_menus_failing 0\n", $metrics);
        self::assertStringContainsString('@mcpTool(name: "food_record_order"', (string) $tools->getBody());
        self::assertNotSame('', $health->getHeaderLine('x-correlation-id'), 'the middleware ran');
    }

    public function testAnOrderIsKeptAndReadBack(): void
    {
        $kernel = TestContainer::kernel();

        $kept = $kernel->handle(Requests::json('/graphql/admin', [
            'query' => 'mutation($text: String!) { recordFoodOrder(input: { text: $text,'
                . ' confirmedAt: "2026-12-16T08:00:00.000Z" }) { weeks new userErrors { code } } }',
            'variables' => ['text' => Mails::confirming('1001', [
                Made::line('2026-W52', 1, 'A1', 'Bean soup', 900),
            ])],
        ]));
        $days = $kernel->handle(Requests::json('/graphql/admin', [
            'query' => '{ foodOrderedDays(from: "2026-12-21", through: "2026-12-27") { day dishes { name details } } }',
        ]));

        self::assertSame(['data' => ['recordFoodOrder' => [
            'weeks' => ['2026-W52'], 'new' => true, 'userErrors' => [],
        ]]], Responses::json($kept));
        self::assertSame(['data' => ['foodOrderedDays' => [
            ['day' => '2026-12-21', 'dishes' => [['name' => 'Bean soup', 'details' => 'PENDING']]],
        ]]], Responses::json($days));
    }

    public function testAFoodIsKeptAndEaten(): void
    {
        $kernel = TestContainer::kernel();
        $ask = static fn (string $query): mixed => Responses::json(
            $kernel->handle(Requests::json('/graphql/admin', ['query' => $query])),
        );

        $ask('mutation { saveFood(input: { name: "Egg", unit: PIECE, values: { kcal: 80 }, source: "label" })'
            . ' { userErrors { code } } }');
        $table = json_encode($ask('{ foodTable { foods { id } } }'), JSON_THROW_ON_ERROR);
        self::assertSame(1, preg_match('/"id":"([^"]+)"/', $table, $id));
        $food = $id[1] ?? '';
        $day = $ask('mutation { saveFoodMeal(input: { day: "2026-12-16", kind: BREAKFAST, lines: ['
            . "{ foodId: \"$food\", amount: 2 }] }) { day { values { kcal } missing } userErrors { code } } }");

        self::assertSame(['data' => ['saveFoodMeal' => [
            'day' => ['values' => ['kcal' => 160], 'missing' => ['LUNCH', 'DINNER']],
            'userErrors' => [],
        ]]], $day);
    }
}
