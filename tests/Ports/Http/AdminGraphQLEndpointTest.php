<?php

declare(strict_types=1);

namespace App\Tests\Ports\Http;

use App\Application\AskMenus\AskMenus;
use App\Application\ListLunches\Data\Lunch;
use App\Application\ListLunches\Data\Lunches;
use App\Application\ListLunches\Data\LunchesQuery;
use App\Application\ListLunches\ListLunches;
use App\Application\ListOrderedDays\Data\DayDish;
use App\Application\ListOrderedDays\Data\OrderedDay;
use App\Application\ListOrderedDays\Data\OrderedDays;
use App\Application\ListOrderedDays\Data\OrderedDaysQuery;
use App\Application\ListOrderedDays\ListOrderedDays;
use App\Application\ListTeletalMenus\Data\TeletalMenus;
use App\Application\ListTeletalMenus\Data\TeletalMenusQuery;
use App\Application\ListTeletalMenus\ListTeletalMenus;
use App\Application\RecordOrder\Data\ConfirmedOrder;
use App\Application\RecordOrder\Data\RecordedOrder;
use App\Application\RecordOrder\RecordOrder;
use App\Application\ShowLunchToTell\Data\LunchToTell;
use App\Application\ShowLunchToTell\ShowLunchToTell;
use App\Application\ShowMenuStatus\ShowMenuStatus;
use App\Application\ShowTeletalDish\Data\DishQuery;
use App\Application\ShowTeletalDish\ShowTeletalDish;
use App\Domain\Allergen;
use App\Domain\Confirmation;
use App\Domain\MenuStatus;
use App\Domain\Nutrition;
use App\Domain\OrderedDish;
use App\Domain\TeletalCourse;
use App\Domain\TeletalCourseKind;
use App\Domain\TeletalDetails;
use App\Domain\TeletalDish;
use App\Domain\TeletalDishNotFound;
use App\Domain\TeletalDishType;
use App\Domain\TeletalMenu;
use App\Domain\TeletalProblem;
use App\Domain\UnreadableConfirmation;
use App\Presentation\Http\GraphQL\AdminGraphQLEndpoint;
use App\Tests\Support\Made;
use App\Tests\TestContainer;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;
use Safe\DateTimeImmutable;
use Tkotosz\Container\Container;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;
use Turnout\Testing\StandIn;

/** The GraphQL endpoint on requests, stand-ins in place of its use cases: the translation both ways. */
final class AdminGraphQLEndpointTest extends TestCase
{
    private const array NO_NUTRITION = ['fat' => null, 'protein' => null];

    public function testTheWeeksAndTheMenuOfOne(): void
    {
        $at = new DateTimeImmutable('2026-12-16T08:00:00Z');
        $list = StandIn::giving(new TeletalMenus([new TeletalMenu(Made::week('2027-W01'), 'v1', [
            new TeletalDish(6, 'Q', 'Menu 2', false, 2100, 'Menus', 'Menu 2', null),
            new TeletalDish(1, 'A1', 'Bean soup', true, 900, 'Soups', 'Soups', TeletalDishType::Soup),
        ])]));

        $answer = self::send(self::query(
            '{ foodTeletalWeeks { weeks { week dishCount days } status { lastFetchAt lastSuccessAt failingSince asked'
            . ' problem { message whatToDo } } }'
            . ' foodTeletalMenu(week: "2027-W01") { day code name named price category menuName type } }',
        ), [
            ListTeletalMenus::class => $list,
            ShowMenuStatus::class => StandIn::giving(
                new MenuStatus($at, null, $at, new TeletalProblem('Down', 'Wait.'), true),
            ),
        ]);

        self::assertEquals(new TeletalMenusQuery('2027-W01'), $list->received());
        self::assertSame(['data' => [
            'foodTeletalWeeks' => [
                'weeks' => [['week' => '2027-W01', 'dishCount' => 2, 'days' => [1, 6]]],
                'status' => [
                    'lastFetchAt' => '2026-12-16T08:00:00.000Z',
                    'lastSuccessAt' => null,
                    'failingSince' => '2026-12-16T08:00:00.000Z',
                    'asked' => true,
                    'problem' => ['message' => 'Down', 'whatToDo' => 'Wait.'],
                ],
            ],
            'foodTeletalMenu' => [
                ['day' => 6, 'code' => 'Q', 'name' => 'Menu 2', 'named' => false, 'price' => 2100,
                    'category' => 'Menus', 'menuName' => 'Menu 2', 'type' => null],
                ['day' => 1, 'code' => 'A1', 'name' => 'Bean soup', 'named' => true, 'price' => 900,
                    'category' => 'Soups', 'menuName' => 'Soups', 'type' => 'SOUP'],
            ],
        ]], Responses::json($answer));
    }

    /** @param array<string, mixed>|null $expected */
    #[DataProvider('dishes')]
    public function testADishOnTheMenu(object $result, ?array $expected): void
    {
        $show = StandIn::giving($result);
        $answer = self::send(self::query(
            '{ foodTeletalDetails(week: "2027-W01", day: 1, code: "Q") { kcal problem'
            . ' courses { name kcal kind photo allergens ingredients nutrition { fat protein } } } }',
        ), [ShowTeletalDish::class => $show]);

        self::assertEquals(new DishQuery('2027-W01', 1, 'Q'), $show->received());
        self::assertSame(['data' => ['foodTeletalDetails' => $expected]], Responses::json($answer));
    }

    /** @return iterable<string, array{object, array<string, mixed>|null}> */
    public static function dishes(): iterable
    {
        yield 'its details' => [
            self::details(),
            ['kcal' => 500.5, 'problem' => null, 'courses' => self::courses()],
        ];
        yield 'a problem at Teletál' => [
            new TeletalProblem('Teletál did not answer', 'Wait.'),
            ['kcal' => null, 'problem' => 'Teletál did not answer', 'courses' => []],
        ];
        yield 'no such dish' => [new TeletalDishNotFound(), null];
    }

    public function testTheOrderedDays(): void
    {
        $list = StandIn::giving(new OrderedDays([new OrderedDay(Made::day('2027-01-04'), [
            new DayDish(
                new OrderedDish(Made::dish('2027-W01', 1, 'P'), self::details()),
                'Soup, Rice',
                'Menu 1',
                2,
                3000,
            ),
            new DayDish(new OrderedDish(Made::dish('2027-W01', 1, 'A1')), 'Pea soup', null, 1, 900),
            new DayDish(new OrderedDish(Made::dish('2027-W01', 1, 'A2'), null, false), 'Lost soup', null, 1, 950),
        ])]));

        $answer = self::send(self::query(
            '{ foodOrderedDays(from: "2027-01-04", through: "2027-01-10") { day kcal price dishes { code name menu'
            . ' quantity price kcal photo details nutrition { fat protein }'
            . ' courses { name kcal kind photo allergens ingredients nutrition { fat protein } } } } }',
        ), [ListOrderedDays::class => $list]);

        self::assertEquals(
            new OrderedDaysQuery(Made::day('2027-01-04'), Made::day('2027-01-10')),
            $list->received(),
        );
        $unknown = ['kcal' => null, 'photo' => null];
        self::assertSame(['data' => ['foodOrderedDays' => [[
            'day' => '2027-01-04',
            'kcal' => null,
            'price' => 4850,
            'dishes' => [
                ['code' => 'P', 'name' => 'Soup, Rice', 'menu' => 'Menu 1', 'quantity' => 2, 'price' => 3000,
                    'kcal' => 500.5, 'photo' => 'https://t.example/a.jpg', 'details' => 'KNOWN',
                    'nutrition' => ['fat' => null, 'protein' => 17.5], 'courses' => self::courses()],
                ['code' => 'A1', 'name' => 'Pea soup', 'menu' => null, 'quantity' => 1, 'price' => 900, ...$unknown,
                    'details' => 'PENDING', 'nutrition' => self::NO_NUTRITION, 'courses' => []],
                ['code' => 'A2', 'name' => 'Lost soup', 'menu' => null, 'quantity' => 1, 'price' => 950, ...$unknown,
                    'details' => 'NONE', 'nutrition' => self::NO_NUTRITION, 'courses' => []],
            ],
        ]]]], Responses::json($answer));
    }

    /** @param array{int, int} $asked */
    #[DataProvider('pages')]
    public function testEveryLunch(string $arguments, string $words, array $asked): void
    {
        $dish = new DayDish(new OrderedDish(Made::dish('2027-W01', 1, 'A1')), 'Pea soup', null, 1, 900);
        $list = StandIn::giving(new Lunches(7, [new Lunch(Made::day('2027-01-04'), $dish)]));

        $answer = self::send(
            self::query('{ foodLunches' . $arguments . ' { total lunches { day dish { code name price } } } }'),
            [ListLunches::class => $list],
        );

        self::assertEquals(new LunchesQuery($words, ...$asked), $list->received());
        self::assertSame(['data' => ['foodLunches' => ['total' => 7, 'lunches' => [[
            'day' => '2027-01-04',
            'dish' => ['code' => 'A1', 'name' => 'Pea soup', 'price' => 900],
        ]]]]], Responses::json($answer));
    }

    /** @return iterable<string, array{string, string, array{int, int}}> */
    public static function pages(): iterable
    {
        yield 'the newest' => ['', '', [50, 0]];
        yield 'the next of those found' => ['(words: "pea", first: 20, skip: 40)', 'pea', [20, 40]];
        yield 'at most a hundred' => ['(first: 5000, skip: -3)', '', [100, 0]];
        yield 'none' => ['(first: -1)', '', [0, 0]];
    }

    /** @param array<string, mixed>|null $expected */
    #[DataProvider('lunches')]
    public function testTheLunchToTellOf(LunchToTell $lunch, ?array $expected): void
    {
        $answer = self::send(
            self::query('{ foodLunchToTell { day kcal price dishes { code name } } }'),
            [ShowLunchToTell::class => StandIn::giving($lunch)],
        );

        self::assertSame(['data' => ['foodLunchToTell' => $expected]], Responses::json($answer));
    }

    /** @return iterable<string, array{LunchToTell, array<string, mixed>|null}> */
    public static function lunches(): iterable
    {
        $menu = new OrderedDish(Made::dish('2027-W01', 1, 'P'), self::details());
        yield 'ordered for today' => [
            new LunchToTell(new OrderedDay(
                Made::day('2027-01-04'),
                [new DayDish($menu, 'Soup, Rice', 'Menu 1', 1, 1500)],
            )),
            [
                'day' => '2027-01-04',
                'kcal' => 500.5,
                'price' => 1500,
                'dishes' => [['code' => 'P', 'name' => 'Soup, Rice']],
            ],
        ];
        yield 'nothing to tell of' => [new LunchToTell(null), null];
    }

    /** @param array<string, mixed> $expected */
    #[DataProvider('recorded')]
    public function testAnOrderIsRecorded(object $result, array $expected): void
    {
        $record = StandIn::giving($result);
        $answer = self::send(self::query(
            'mutation { recordFoodOrder(input: { text: "The mail", confirmedAt: "2026-12-16T09:00:00.000+01:00" }) {'
            . ' weeks new userErrors { path code message } } }',
        ), [RecordOrder::class => $record]);

        self::assertEquals(
            new ConfirmedOrder('The mail', new DateTimeImmutable('2026-12-16T09:00:00+01:00')),
            $record->received(),
        );
        self::assertSame(['data' => ['recordFoodOrder' => $expected]], Responses::json($answer));
    }

    /** @return iterable<string, array{object, array<string, mixed>}> */
    public static function recorded(): iterable
    {
        $order = new Confirmation('1001', [
            Made::line('2027-W01', 1, 'A1', 'Bean soup', 900),
            Made::line('2026-W53', 1, 'A1', 'Bean soup', 900),
        ]);
        $weeks = ['2026-W53', '2027-W01'];
        yield 'a new one' => [new RecordedOrder($order, true), ['weeks' => $weeks, 'new' => true, 'userErrors' => []]];
        yield 'one kept before' => [
            new RecordedOrder($order, false),
            ['weeks' => $weeks, 'new' => false, 'userErrors' => []],
        ];
        yield 'one that is unreadable' => [
            new UnreadableConfirmation('It has no total'),
            ['weeks' => null, 'new' => false, 'userErrors' => [[
                'path' => ['input', 'text'],
                'code' => 'UNREADABLE',
                'message' => "The order can't be read: It has no total.",
            ]]],
        ];
    }

    public function testTheMenusAreAskedFor(): void
    {
        $answer = self::send(
            self::query('mutation { fetchFoodMenus { status { asked } userErrors { code } } }'),
            [AskMenus::class => StandIn::giving(new MenuStatus(asked: true))],
        );

        self::assertSame(
            ['data' => ['fetchFoodMenus' => ['status' => ['asked' => true], 'userErrors' => []]]],
            Responses::json($answer),
        );
    }

    /** @return iterable<string, array{string, class-string}> */
    public static function operations(): iterable
    {
        yield 'the menus' => ['{ foodTeletalMenu(week: "2027-W01") { code } }', ListTeletalMenus::class];
        yield 'their status' => ['{ foodTeletalWeeks { weeks { week } } }', ShowMenuStatus::class];
        yield 'a dish' => [
            '{ foodTeletalDetails(week: "2027-W01", day: 1, code: "Q") { kcal } }',
            ShowTeletalDish::class,
        ];
        yield 'the orders' => [
            '{ foodOrderedDays(from: "2027-01-04", through: "2027-01-04") { day } }',
            ListOrderedDays::class,
        ];
        yield 'the lunches' => ['{ foodLunches { total } }', ListLunches::class];
        yield 'the lunch to tell of' => ['{ foodLunchToTell { day } }', ShowLunchToTell::class];
        yield 'an order' => [
            'mutation { recordFoodOrder(input: { text: "a", confirmedAt: "2026-12-16T08:00:00.000Z" }) { new } }',
            RecordOrder::class,
        ];
        yield 'a fetch' => ['mutation { fetchFoodMenus { status { asked } } }', AskMenus::class];
    }

    /** @param class-string $useCase */
    #[DataProvider('operations')]
    public function testAStoreThatIsDownIsAGraphQLError(string $query, string $useCase): void
    {
        self::assertGraphQLError($query, [
            $useCase => StandIn::giving(new BrokenPipe(new RuntimeException('down'), 'step')),
        ]);
    }

    /** @return iterable<string, array{string}> */
    public static function wrongArguments(): iterable
    {
        yield 'a day that is none' => ['{ foodOrderedDays(from: "2027-02-30", through: "2027-03-01") { day } }'];
        yield 'days the wrong way round' => ['{ foodDays(from: "2027-01-02", through: "2027-01-01") { day } }'];
        yield 'too many days' => ['{ foodOrderedDays(from: "2020-01-01", through: "2027-01-01") { day } }'];
        yield 'a time that is none' => [
            'mutation { recordFoodOrder(input: { text: "a", confirmedAt: "soon-ish" }) { new } }',
        ];
    }

    #[DataProvider('wrongArguments')]
    public function testAWrongArgumentIsAGraphQLError(string $query): void
    {
        self::assertGraphQLError($query, []);
    }

    public function testABodyThatIsNoGraphQLRequestIs400(): void
    {
        $answer = self::send(Requests::json('/graphql/admin', ['nothing' => 'here']), []);

        self::assertSame(400, Responses::status($answer));
    }

    private static function details(): TeletalDetails
    {
        return new TeletalDetails([
            new TeletalCourse(
                'Soup',
                200.5,
                TeletalCourseKind::Soup,
                'https://t.example/a.jpg',
                [Allergen::Egg],
                'egg',
                new Nutrition(fat: 10.5, protein: 12.5),
            ),
            new TeletalCourse('Rice', 300, null, null, null, null, new Nutrition(protein: 5)),
        ]);
    }

    /** @return list<array<string, mixed>> what `details()` is answered as */
    private static function courses(): array
    {
        return [
            ['name' => 'Soup', 'kcal' => 200.5, 'kind' => 'SOUP', 'photo' => 'https://t.example/a.jpg',
                'allergens' => ['EGG'], 'ingredients' => 'egg', 'nutrition' => ['fat' => 10.5, 'protein' => 12.5]],
            ['name' => 'Rice', 'kcal' => 300, 'kind' => null, 'photo' => null, 'allergens' => null,
                'ingredients' => null, 'nutrition' => ['fat' => null, 'protein' => 5]],
        ];
    }

    /** @param array<class-string, StandIn> $standIns */
    private static function assertGraphQLError(string $query, array $standIns): void
    {
        $answer = self::send(self::query($query), $standIns);

        self::assertSame(200, Responses::status($answer));
        $json = Responses::json($answer);
        self::assertIsArray($json);
        self::assertArrayHasKey('errors', $json);
    }

    private static function query(string $query): ServerRequestInterface
    {
        return Requests::json('/graphql/admin', ['query' => $query]);
    }

    /** @param array<class-string, StandIn> $standIns */
    private static function send(ServerRequestInterface $request, array $standIns): mixed
    {
        // the resolvers run the use cases through the container's Pipelines: the stand-ins go there
        $container = TestContainer::create([
            Pipelines::class => static fn (Container $c): Pipelines => new Pipelines($c)->with($standIns),
        ]);
        $endpoint = $container->get(Pipelines::class)->resolve(AdminGraphQLEndpoint::class);
        $answer = $endpoint($request);
        if ($answer instanceof NotAccepted) {
            throw new LogicException('The endpoint did not take the request');
        }

        return $answer;
    }
}
