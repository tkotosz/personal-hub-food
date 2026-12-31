<?php

declare(strict_types=1);

namespace App\Presentation\Http\GraphQL;

use App\Application\ListFoodDays\Data\FoodDaysQuery;
use App\Application\ListFoodDays\ListFoodDays;
use App\Application\ListFoods\Data\FoodsQuery;
use App\Application\ListFoods\Data\FoodTable;
use App\Application\ListFoods\ListFoods;
use App\Application\RemoveFood\Data\FoodToRemove;
use App\Application\RemoveFood\Data\RemovedFood;
use App\Application\RemoveFood\RemoveFood;
use App\Application\RemoveMeal\Data\MealToRemove;
use App\Application\RemoveMeal\RemoveMeal;
use App\Application\RemoveUsualMeal\Data\RemovedUsualMeal;
use App\Application\RemoveUsualMeal\Data\UsualMealToRemove;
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
use App\Domain\UsualMeal;
use App\Domain\UsualMealNotFound;
use Closure;
use RuntimeException;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipelines;

/** The part of the admin subgraph about meals and the owner's table of foods. */
final readonly class MealResolvers
{
    public function __construct(private Pipelines $pipelines)
    {
    }

    /** @return array<string, Closure> by type and field */
    public function all(): array
    {
        return [
            'Query.foodDays' => fn (mixed $root, array $args): array => $this->days(
                new FoodDaysQuery(...Arguments::days($args)),
            ),
            'Query.foodToday' => fn (): array => $this->days(new FoodDaysQuery())[0],
            'Query.foodTable' => fn (mixed $root, array $args): array => $this->table($args),
            'Mutation.saveFood' => fn (mixed $root, array $args): array => $this->saveFood($args),
            'Mutation.removeFood' => fn (mixed $root, array $args): array => $this->removeFood($args),
            'Mutation.saveFoodUsualMeal' => fn (mixed $root, array $args): array => $this->saveUsualMeal($args),
            'Mutation.removeFoodUsualMeal' => fn (mixed $root, array $args): array => $this->removeUsualMeal($args),
            'Mutation.saveFoodMeal' => fn (mixed $root, array $args): array => $this->saveMeal($args),
            'Mutation.removeFoodMeal' => fn (mixed $root, array $args): array => $this->removeMeal($args),
            'Mutation.saveFoodGoal' => fn (mixed $root, array $args): array => $this->saveGoal($args),
        ];
    }

    /** @return non-empty-list<array<string, mixed>> */
    private function days(FoodDaysQuery $query): array
    {
        $days = $this->pipelines->run(ListFoodDays::class, $query);

        return $days instanceof BrokenPipe
            ? throw new RuntimeException('The meals could not be read', 0, $days->exception)
            : array_map(self::dayFields(...), $days->days);
    }

    /**
     * @param array<array-key, mixed> $args
     * @return array<string, mixed>
     */
    private function table(array $args): array
    {
        $table = $this->foods(Arguments::string($args, 'words'));

        return [
            'foods' => array_map(self::foodFields(...), $table->found),
            'usualMeals' => array_map(
                static fn (UsualMeal $meal): array => self::usualMealFields($meal, $table),
                $table->usualMeals,
            ),
        ];
    }

    private function foods(string $words): FoodTable
    {
        $table = $this->pipelines->run(ListFoods::class, new FoodsQuery($words));

        return $table instanceof BrokenPipe
            ? throw new RuntimeException('The foods could not be read', 0, $table->exception)
            : $table;
    }

    /**
     * @param array<array-key, mixed> $args
     * @return array<string, mixed>
     */
    private function saveFood(array $args): array
    {
        $input = Arguments::input($args);
        $food = $this->pipelines->run(SaveFood::class, new FoodEntry(
            Arguments::text($input, 'id'),
            Arguments::string($input, 'name'),
            array_values(array_filter(Arguments::input($input, 'otherNames'), is_string(...))),
            FoodUnit::from(strtolower(Arguments::string($input, 'unit'))),
            Arguments::values(Arguments::input($input, 'values')),
            Arguments::string($input, 'source'),
        ));

        return match (true) {
            $food instanceof Food => ['food' => self::foodFields($food), 'userErrors' => []],
            $food instanceof BrokenPipe => throw new RuntimeException(
                'The food could not be kept',
                0,
                $food->exception,
            ),
            default => ['food' => null, 'userErrors' => [self::error($food)]],
        };
    }

    /**
     * @param array<array-key, mixed> $args
     * @return array<string, mixed>
     */
    private function removeFood(array $args): array
    {
        $food = $this->pipelines->run(RemoveFood::class, new FoodToRemove(Arguments::string($args, 'id')));

        return match (true) {
            $food instanceof RemovedFood => ['removedId' => $food->id, 'userErrors' => []],
            $food instanceof BrokenPipe => throw new RuntimeException(
                'The food could not be removed',
                0,
                $food->exception,
            ),
            default => ['removedId' => null, 'userErrors' => [self::error($food)]],
        };
    }

    /**
     * @param array<array-key, mixed> $args
     * @return array<string, mixed>
     */
    private function saveUsualMeal(array $args): array
    {
        $input = Arguments::input($args);
        $meal = $this->pipelines->run(SaveUsualMeal::class, new UsualMealEntry(
            Arguments::text($input, 'id'),
            Arguments::string($input, 'name'),
            array_map(static fn (array $food): FoodAmount => new FoodAmount(
                Arguments::string($food, 'foodId'),
                Arguments::number($food, 'amount') ?? 0.0,
            ), Arguments::inputs($input, 'foods')),
        ));

        return match (true) {
            $meal instanceof UsualMeal => [
                'usualMeal' => self::usualMealFields($meal, $this->foods('')),
                'userErrors' => [],
            ],
            $meal instanceof BrokenPipe => throw new RuntimeException(
                'The usual meal could not be kept',
                0,
                $meal->exception,
            ),
            default => ['usualMeal' => null, 'userErrors' => [self::error($meal)]],
        };
    }

    /**
     * @param array<array-key, mixed> $args
     * @return array<string, mixed>
     */
    private function removeUsualMeal(array $args): array
    {
        $meal = $this->pipelines->run(RemoveUsualMeal::class, new UsualMealToRemove(Arguments::string($args, 'id')));

        return match (true) {
            $meal instanceof RemovedUsualMeal => ['removedId' => $meal->id, 'userErrors' => []],
            $meal instanceof BrokenPipe => throw new RuntimeException(
                'The usual meal could not be removed',
                0,
                $meal->exception,
            ),
            default => ['removedId' => null, 'userErrors' => [self::error($meal)]],
        };
    }

    /**
     * @param array<array-key, mixed> $args
     * @return array<string, mixed>
     */
    private function saveMeal(array $args): array
    {
        $input = Arguments::input($args);
        $day = $this->pipelines->run(SaveMeal::class, new MealEntry(
            Arguments::day($input, 'day'),
            self::kind($input),
            array_map(static fn (array $line): LineEntry => new LineEntry(
                Arguments::number($line, 'amount'),
                Arguments::text($line, 'foodId'),
                Arguments::text($line, 'usualMealId'),
                Arguments::text($line, 'dishCode'),
                Arguments::text($line, 'dishDay') === null ? null : Arguments::day($line, 'dishDay'),
                Arguments::string($line, 'name'),
                is_array($line['values'] ?? null) ? Arguments::values($line['values']) : null,
            ), Arguments::inputs($input, 'lines')),
            ($input['add'] ?? false) === true,
        ));

        return match (true) {
            $day instanceof FoodDay => ['day' => self::dayFields($day), 'userErrors' => []],
            $day instanceof BrokenPipe => throw new RuntimeException('The meal could not be kept', 0, $day->exception),
            default => ['day' => null, 'userErrors' => [self::error($day)]],
        };
    }

    /**
     * @param array<array-key, mixed> $args
     * @return array<string, mixed>
     */
    private function removeMeal(array $args): array
    {
        $day = $this->pipelines->run(
            RemoveMeal::class,
            new MealToRemove(Arguments::day($args, 'day'), self::kind($args)),
        );

        return $day instanceof BrokenPipe
            ? throw new RuntimeException('The meal could not be removed', 0, $day->exception)
            : ['day' => self::dayFields($day), 'userErrors' => []];
    }

    /**
     * @param array<array-key, mixed> $args
     * @return array<string, mixed>
     */
    private function saveGoal(array $args): array
    {
        $calories = $args['calories'] ?? null;
        $day = $this->pipelines->run(SaveGoal::class, new GoalEntry(is_int($calories) ? $calories : 0));

        return match (true) {
            $day instanceof FoodDay => ['day' => self::dayFields($day), 'userErrors' => []],
            $day instanceof BrokenPipe => throw new RuntimeException('The goal could not be kept', 0, $day->exception),
            default => ['day' => null, 'userErrors' => [self::error($day)]],
        };
    }

    /** @param array<array-key, mixed> $args */
    private static function kind(array $args): MealKind
    {
        return MealKind::from(strtolower(Arguments::string($args, 'kind')));
    }

    /** @return array{path: list<string>, code: string, message: string} */
    private static function error(
        FoodNotFound|UsualMealNotFound|DishNotOrdered|NameTaken|FoodInUse|InvalidValue $error,
    ): array {
        [$path, $code, $message] = match (true) {
            $error instanceof FoodNotFound => ['foodId', 'NOT_FOUND', 'There is no such food.'],
            $error instanceof UsualMealNotFound => ['usualMealId', 'NOT_FOUND', 'There is no such usual meal.'],
            $error instanceof DishNotOrdered => [
                'dishCode',
                'NOT_ORDERED',
                'No dish with this code was ordered for that day.',
            ],
            $error instanceof NameTaken => ['name', 'TAKEN', "There is one called $error->name: $error->id."],
            $error instanceof FoodInUse => ['id', 'IN_USE', "It is part of the usual meal $error->usualMeal."],
            $error instanceof InvalidValue => [$error->what, 'INVALID', "This can't be right: $error->what."],
        };

        return ['path' => ['input', $path], 'code' => $code, 'message' => $message];
    }

    /** @return array<string, mixed> */
    private static function dayFields(FoodDay $day): array
    {
        return [
            'day' => $day->day->asString(),
            'meals' => array_map(static fn (Meal $meal): array => [
                'kind' => self::name($meal->kind),
                'ordered' => false,
                'lines' => array_map(self::lineFields(...), $meal->lines),
                'kcal' => $meal->kcal(),
            ], $day->meals),
            'waiting' => array_map(static fn (WaitingDish $waiting): array => [
                'day' => $waiting->day->asString(),
                'code' => $waiting->dish->dish->key->code,
                'name' => $waiting->dish->name,
                'portions' => $waiting->portions,
                'kcal' => $waiting->dish->dish->details?->kcal(),
                'photo' => $waiting->dish->photo(),
            ], $day->waiting),
            'missing' => array_map(self::name(...), $day->missing),
            'values' => self::valueFields($day->values()),
            'complete' => $day->isComplete(),
            'goal' => $day->goal,
        ];
    }

    /** @return array<string, mixed> */
    private static function lineFields(MealLine $line): array
    {
        return [
            'name' => $line->name,
            'amount' => $line->amount,
            'unit' => $line->unit === null ? null : self::name($line->unit),
            'values' => $line->values === null ? null : self::valueFields($line->values),
            'foodId' => $line->foodId,
            'usualMealId' => $line->usualMealId,
            'dishCode' => $line->dishCode,
            'dishDay' => $line->dishDay?->asString(),
        ];
    }

    /** @return array<string, mixed> */
    private static function foodFields(Food $food): array
    {
        return [
            'id' => $food->id,
            'name' => $food->name,
            'otherNames' => $food->otherNames,
            'unit' => self::name($food->unit),
            'values' => self::valueFields($food->values),
            'source' => $food->source,
        ];
    }

    /** @return array<string, mixed> */
    private static function usualMealFields(UsualMeal $meal, FoodTable $table): array
    {
        $foods = [];
        $kcal = 0.0;
        foreach ($meal->foods as $amount) {
            $food = array_find($table->all, static fn (Food $one): bool => $one->id === $amount->foodId);
            if ($food !== null) {
                $foods[] = ['food' => self::foodFields($food), 'amount' => $amount->amount];
                $kcal += $food->amount($amount->amount)->kcal;
            }
        }

        return ['id' => $meal->id, 'name' => $meal->name, 'foods' => $foods, 'kcal' => round($kcal, 1)];
    }

    /** @return array<string, ?float> */
    private static function valueFields(FoodValues $values): array
    {
        return [
            'kcal' => $values->kcal,
            'protein' => $values->protein,
            'carbohydrate' => $values->carbohydrate,
            'fat' => $values->fat,
        ];
    }

    private static function name(MealKind|FoodUnit $value): string
    {
        return strtoupper($value->value);
    }
}
