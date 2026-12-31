<?php

declare(strict_types=1);

namespace App\Tests\Ports\Http;

use App\Application\ListFoodDays\Data\FoodDayList;
use App\Application\ListFoodDays\Data\FoodDaysQuery;
use App\Application\ListFoodDays\ListFoodDays;
use App\Application\ListFoods\Data\FoodsQuery;
use App\Application\ListFoods\Data\FoodTable;
use App\Application\ListFoods\ListFoods;
use App\Application\ListOrderedDays\Data\DayDish;
use App\Application\RemoveFood\Data\FoodToRemove;
use App\Application\RemoveFood\Data\RemovedFood;
use App\Application\RemoveFood\RemoveFood;
use App\Application\RemoveMeal\Data\MealToRemove;
use App\Application\RemoveMeal\RemoveMeal;
use App\Application\RemoveUsualMeal\Data\RemovedUsualMeal;
use App\Application\RemoveUsualMeal\RemoveUsualMeal;
use App\Application\SaveFood\Data\FoodEntry;
use App\Application\SaveFood\SaveFood;
use App\Application\SaveGoal\Data\GoalEntry;
use App\Application\SaveGoal\SaveGoal;
use App\Application\SaveMeal\Data\LineEntry;
use App\Application\SaveMeal\Data\MealEntry;
use App\Application\SaveMeal\SaveMeal;
use App\Application\SaveUsualMeal\Data\UsualMealEntry;
use App\Application\SaveUsualMeal\SaveUsualMeal;
use App\Application\Shared\Data\FoodDay;
use App\Application\Shared\Data\WaitingDish;
use App\Domain\DishNotOrdered;
use App\Domain\Food;
use App\Domain\FoodAmount;
use App\Domain\FoodInUse;
use App\Domain\FoodNotFound;
use App\Domain\FoodUnit;
use App\Domain\FoodValues;
use App\Domain\InvalidValue;
use App\Domain\Meal;
use App\Domain\MealKind;
use App\Domain\MealLine;
use App\Domain\NameTaken;
use App\Domain\OrderedDish;
use App\Domain\UsualMeal;
use App\Domain\UsualMealNotFound;
use App\Tests\Support\Made;
use App\Tests\TestContainer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tkotosz\Container\Container;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;
use Turnout\Testing\StandIn;

/** The meals' part of the GraphQL endpoint, stand-ins in place of its use cases: the translation both ways. */
final class MealFieldsTest extends TestCase
{
    public function testTheDays(): void
    {
        $list = StandIn::giving(new FoodDayList([self::day()]));

        $answer = self::send('{ foodDays(from: "2027-01-04", through: "2027-01-05") { day missing complete goal'
            . ' values { kcal protein carbohydrate fat } waiting { day code name portions kcal photo }'
            . ' meals { kind ordered kcal lines { name amount unit foodId'
            . ' usualMealId dishCode dishDay values { kcal protein } } } } }', [ListFoodDays::class => $list]);

        self::assertEquals(new FoodDaysQuery(Made::day('2027-01-04'), Made::day('2027-01-05')), $list->received());
        self::assertSame(['data' => ['foodDays' => [[
            'day' => '2027-01-04',
            'missing' => ['DINNER'],
            'complete' => false,
            'goal' => -200,
            'values' => ['kcal' => 282, 'protein' => null, 'carbohydrate' => null, 'fat' => null],
            'waiting' => [[
                'day' => '2027-01-03', 'code' => 'P', 'name' => 'Bean soup', 'portions' => 0.5, 'kcal' => null,
                'photo' => null,
            ]],
            'meals' => [
                ['kind' => 'BREAKFAST', 'ordered' => false, 'kcal' => 282, 'lines' => [[
                    'name' => 'Oatmeal', 'amount' => 60, 'unit' => 'GRAM', 'foodId' => 'f1', 'usualMealId' => null,
                    'dishCode' => null, 'dishDay' => null, 'values' => ['kcal' => 222, 'protein' => 7.8],
                ], [
                    'name' => 'Coffee', 'amount' => 2, 'unit' => 'PORTION', 'foodId' => null, 'usualMealId' => 'u1',
                    'dishCode' => null, 'dishDay' => null, 'values' => ['kcal' => 60, 'protein' => null],
                ]]],
                ['kind' => 'LUNCH', 'ordered' => false, 'kcal' => null, 'lines' => [[
                    'name' => 'Pea soup', 'amount' => 1, 'unit' => 'PORTION', 'foodId' => null, 'usualMealId' => null,
                    'dishCode' => 'A1', 'dishDay' => '2027-01-04', 'values' => null,
                ]]],
            ],
        ]]]], $answer);
    }

    public function testToday(): void
    {
        $list = StandIn::giving(new FoodDayList([self::day()]));

        $answer = self::send('{ foodToday { day missing } }', [ListFoodDays::class => $list]);

        self::assertEquals(new FoodDaysQuery(), $list->received());
        self::assertSame(
            ['data' => ['foodToday' => ['day' => '2027-01-04', 'missing' => ['DINNER']]]],
            $answer,
        );
    }

    public function testTheTableOfFoods(): void
    {
        $list = StandIn::giving(self::table());

        $answer = self::send('{ foodTable(words: "oat") { foods { id name otherNames unit source'
            . ' values { kcal protein fat } } usualMeals { id name kcal foods { amount food { name } } } } }', [
                ListFoods::class => $list,
            ]);

        self::assertEquals(new FoodsQuery('oat'), $list->received());
        self::assertSame(['data' => ['foodTable' => [
            'foods' => [[
                'id' => 'f1', 'name' => 'Oatmeal', 'otherNames' => ['zab'], 'unit' => 'GRAM', 'source' => 'label',
                'values' => ['kcal' => 370, 'protein' => 13, 'fat' => null],
            ]],
            'usualMeals' => [[
                'id' => 'u1', 'name' => 'Porridge', 'kcal' => 185,
                'foods' => [['amount' => 50, 'food' => ['name' => 'Oatmeal']]],
            ]],
        ]]], $answer);
    }

    public function testAFoodIsSaved(): void
    {
        $save = StandIn::giving(self::food());

        $answer = self::send('mutation { saveFood(input: { id: "f1", name: "Oatmeal", otherNames: ["zab"], unit: GRAM,'
            . ' values: { kcal: 370, protein: 13 }, source: "label" }) { food { id } userErrors { code } } }', [
                SaveFood::class => $save,
            ]);

        self::assertEquals(
            new FoodEntry('f1', 'Oatmeal', ['zab'], FoodUnit::Gram, new FoodValues(370, 13), 'label'),
            $save->received(),
        );
        self::assertSame(['data' => ['saveFood' => ['food' => ['id' => 'f1'], 'userErrors' => []]]], $answer);
    }

    public function testAUsualMealIsSaved(): void
    {
        $meal = new UsualMeal('u1', 'Porridge', [new FoodAmount('f1', 50)]);
        $save = StandIn::giving($meal);

        $answer = self::send('mutation { saveFoodUsualMeal(input: { name: "Porridge",'
            . ' foods: [{ foodId: "f1", amount: 50 }] }) { usualMeal { id kcal } userErrors { code } } }', [
                SaveUsualMeal::class => $save,
                ListFoods::class => StandIn::giving(self::table()),
            ]);

        self::assertEquals(new UsualMealEntry(null, 'Porridge', $meal->foods), $save->received());
        self::assertSame(['data' => ['saveFoodUsualMeal' => [
            'usualMeal' => ['id' => 'u1', 'kcal' => 185],
            'userErrors' => [],
        ]]], $answer);
    }

    public function testAMealIsSaved(): void
    {
        $save = StandIn::giving(self::day());

        $answer = self::send('mutation { saveFoodMeal(input: { day: "2027-01-04", kind: SNACK, add: true, lines: ['
            . ' { foodId: "f1", amount: 60 }, { usualMealId: "u1" }, { dishCode: "A1", dishDay: "2027-01-02",'
            . ' amount: 0.5 }, { name: "Cake", values: { kcal: 300 } } ] }) { day { day } userErrors { code } } }', [
                SaveMeal::class => $save,
            ]);

        self::assertEquals(new MealEntry(Made::day('2027-01-04'), MealKind::Snack, [
            new LineEntry(60, foodId: 'f1'),
            new LineEntry(usualMealId: 'u1'),
            new LineEntry(0.5, dishCode: 'A1', dishDay: Made::day('2027-01-02')),
            new LineEntry(name: 'Cake', values: new FoodValues(300)),
        ], true), $save->received());
        $day = ['day' => '2027-01-04'];
        self::assertSame(['data' => ['saveFoodMeal' => ['day' => $day, 'userErrors' => []]]], $answer);
    }

    public function testThingsAreRemoved(): void
    {
        $food = StandIn::giving(new RemovedFood('f1'));
        $meal = StandIn::giving(self::day());

        $answer = self::send('mutation { removeFood(id: "f1") { removedId userErrors { code } }'
            . ' removeFoodUsualMeal(id: "u1") { removedId userErrors { code } }'
            . ' removeFoodMeal(day: "2027-01-04", kind: LUNCH) { day { day } userErrors { code } } }', [
                RemoveFood::class => $food,
                RemoveUsualMeal::class => StandIn::giving(new RemovedUsualMeal('u1')),
                RemoveMeal::class => $meal,
            ]);

        self::assertEquals(new FoodToRemove('f1'), $food->received());
        self::assertEquals(new MealToRemove(Made::day('2027-01-04'), MealKind::Lunch), $meal->received());
        self::assertSame(['data' => [
            'removeFood' => ['removedId' => 'f1', 'userErrors' => []],
            'removeFoodUsualMeal' => ['removedId' => 'u1', 'userErrors' => []],
            'removeFoodMeal' => ['day' => ['day' => '2027-01-04'], 'userErrors' => []],
        ]], $answer);
    }

    public function testAGoalIsSet(): void
    {
        $save = StandIn::giving(self::day());

        $answer = self::send('mutation { saveFoodGoal(calories: -200) { day { day goal } userErrors { code } } }', [
            SaveGoal::class => $save,
        ]);

        self::assertEquals(new GoalEntry(-200), $save->received());
        self::assertSame(['data' => ['saveFoodGoal' => [
            'day' => ['day' => '2027-01-04', 'goal' => -200],
            'userErrors' => [],
        ]]], $answer);
    }

    private const array OPERATIONS = [
        SaveFood::class => 'saveFood(input: { name: "a", unit: PIECE, values: { kcal: 1 }, source: "" })',
        RemoveFood::class => 'removeFood(id: "f1")',
        SaveUsualMeal::class => 'saveFoodUsualMeal(input: { name: "a", foods: [] })',
        RemoveUsualMeal::class => 'removeFoodUsualMeal(id: "u1")',
        SaveMeal::class => 'saveFoodMeal(input: { day: "2027-01-04", kind: LUNCH, lines: [] })',
        RemoveMeal::class => 'removeFoodMeal(day: "2027-01-04", kind: LUNCH)',
        SaveGoal::class => 'saveFoodGoal(calories: 600)',
    ];

    /** @return iterable<string, array{class-string, object, string, string}> */
    public static function errors(): iterable
    {
        yield 'a food that is not there' => [SaveFood::class, new FoodNotFound(), 'foodId', 'NOT_FOUND'];
        yield 'a name taken' => [SaveFood::class, new NameTaken('Egg', 'f2'), 'name', 'TAKEN'];
        yield 'a value that can\'t be' => [SaveFood::class, new InvalidValue('kcal'), 'kcal', 'INVALID'];
        yield 'a food in use' => [RemoveFood::class, new FoodInUse('Porridge'), 'id', 'IN_USE'];
        yield 'a usual meal of nothing' => [SaveUsualMeal::class, new InvalidValue('foods'), 'foods', 'INVALID'];
        yield 'no such usual meal' => [
            RemoveUsualMeal::class,
            new UsualMealNotFound(),
            'usualMealId',
            'NOT_FOUND',
        ];
        yield 'a dish not ordered' => [SaveMeal::class, new DishNotOrdered(), 'dishCode', 'NOT_ORDERED'];
        yield 'too much of a goal' => [SaveGoal::class, new InvalidValue('calories'), 'calories', 'INVALID'];
    }

    /** @param class-string $useCase */
    #[DataProvider('errors')]
    public function testWhatIsRefusedIsAUserError(string $useCase, object $error, string $path, string $code): void
    {
        $answer = self::send('mutation { it: ' . self::OPERATIONS[$useCase] . ' { userErrors { path code } } }', [
            $useCase => StandIn::giving($error),
        ]);

        self::assertSame(
            ['data' => ['it' => ['userErrors' => [['path' => ['input', $path], 'code' => $code]]]]],
            $answer,
        );
    }

    /** @return iterable<string, array{string, class-string}> */
    public static function operations(): iterable
    {
        yield 'the days' => ['{ foodDays(from: "2027-01-04", through: "2027-01-04") { day } }', ListFoodDays::class];
        yield 'today' => ['{ foodToday { day } }', ListFoodDays::class];
        yield 'the foods' => ['{ foodTable { foods { id } } }', ListFoods::class];
        foreach (self::OPERATIONS as $useCase => $operation) {
            yield $operation => ["mutation { $operation { userErrors { code } } }", $useCase];
        }
    }

    /** @param class-string $useCase */
    #[DataProvider('operations')]
    public function testAStoreThatIsDownIsAGraphQLError(string $query, string $useCase): void
    {
        $answer = self::send($query, [
            $useCase => StandIn::giving(new BrokenPipe(new RuntimeException('down'), 'step')),
        ]);

        self::assertIsArray($answer);
        self::assertArrayHasKey('errors', $answer);
    }

    private static function food(): Food
    {
        return new Food('f1', 'Oatmeal', ['zab'], FoodUnit::Gram, new FoodValues(370, 13), 'label');
    }

    private static function table(): FoodTable
    {
        return new FoodTable(
            [self::food()],
            [new UsualMeal('u1', 'Porridge', [new FoodAmount('f1', 50)])],
            [self::food()],
        );
    }

    private static function day(): FoodDay
    {
        $day = Made::day('2027-01-04');

        return new FoodDay($day, [
            new Meal($day, MealKind::Breakfast, [
                new MealLine('Oatmeal', new FoodValues(222, 7.8), 60, FoodUnit::Gram, 'f1'),
                new MealLine('Coffee', new FoodValues(60), 2, FoodUnit::Portion, usualMealId: 'u1'),
            ]),
            new Meal($day, MealKind::Lunch, [
                MealLine::ofDish($day, 'A1', 'Pea soup', 1, null),
            ]),
        ], [MealKind::Dinner], -200, [new WaitingDish(
            Made::day('2027-01-03'),
            new DayDish(new OrderedDish(Made::dish('2026-W53', 7, 'P')), 'Bean soup', null, 1, 900),
            0.5,
        )]);
    }

    /** @param array<class-string, StandIn> $standIns */
    private static function send(string $query, array $standIns): mixed
    {
        $kernel = TestContainer::kernel([
            Pipelines::class => static fn (Container $c): Pipelines => new Pipelines($c)->with($standIns),
        ]);

        return Responses::json($kernel->handle(Requests::json('/graphql/admin', ['query' => $query])));
    }
}
