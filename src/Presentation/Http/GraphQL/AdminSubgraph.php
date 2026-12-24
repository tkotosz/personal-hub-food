<?php

declare(strict_types=1);

namespace App\Presentation\Http\GraphQL;

use App\Application\AskMenus\AskMenus;
use App\Application\AskMenus\Data\MenusWish;
use App\Application\ListLunches\Data\Lunch;
use App\Application\ListLunches\Data\LunchesQuery;
use App\Application\ListLunches\ListLunches;
use App\Application\ListOrderedDays\Data\DayDish;
use App\Application\ListOrderedDays\Data\OrderedDay;
use App\Application\ListOrderedDays\Data\OrderedDaysQuery;
use App\Application\ListOrderedDays\ListOrderedDays;
use App\Application\ListTeletalMenus\Data\TeletalMenusQuery;
use App\Application\ListTeletalMenus\ListTeletalMenus;
use App\Application\RecordOrder\Data\ConfirmedOrder;
use App\Application\RecordOrder\Data\RecordedOrder;
use App\Application\RecordOrder\RecordOrder;
use App\Application\ShowLunchToTell\Data\LunchToTellQuery;
use App\Application\ShowLunchToTell\ShowLunchToTell;
use App\Application\ShowMenuStatus\Data\MenuStatusQuery;
use App\Application\ShowMenuStatus\ShowMenuStatus;
use App\Application\ShowTeletalDish\Data\DishQuery;
use App\Application\ShowTeletalDish\ShowTeletalDish;
use App\Domain\Allergen;
use App\Domain\MenuStatus;
use App\Domain\Nutrition;
use App\Domain\TeletalCourse;
use App\Domain\TeletalDetails;
use App\Domain\TeletalDish;
use App\Domain\TeletalDishNotFound;
use App\Domain\TeletalMenu;
use App\Domain\TeletalProblem;
use App\Domain\UnreadableConfirmation;
use App\Domain\Week;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Tkotosz\GraphQLFederation\Subgraph;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipelines;

use function Safe\file_get_contents;

/**
 * The admin GraphQL subgraph (`schema/admin.graphql`, a Federation v2 subgraph): each field that
 * needs one resolved by running a use case. Expected problems come back as `userErrors`; a store
 * that is down (a `BrokenPipe`) is a GraphQL error, as the conventions say.
 */
final class AdminSubgraph
{
    private const int MOST_LUNCHES = 100;

    private ?Subgraph $subgraph = null;

    public function __construct(private readonly Pipelines $pipelines, private readonly MealResolvers $meals)
    {
    }

    public function subgraph(): Subgraph
    {
        return $this->subgraph ??= new Subgraph(
            sdl: file_get_contents(dirname(__DIR__, 4) . '/schema/admin.graphql'),
            resolvers: [
                'Query.foodTeletalWeeks' => fn (): array => $this->weeks(),
                'Query.foodTeletalMenu' => fn (mixed $root, array $args): ?array => $this->menu($args),
                'Query.foodTeletalDetails' => fn (mixed $root, array $args): ?array => $this->details($args),
                'Query.foodOrderedDays' => fn (mixed $root, array $args): array => $this->orderedDays($args),
                'Query.foodLunches' => fn (mixed $root, array $args): array => $this->lunches($args),
                'Query.foodLunchToTell' => fn (): ?array => $this->lunchToTell(),
                'Mutation.recordFoodOrder' => fn (mixed $root, array $args): array => $this->recordOrder($args),
                'Mutation.fetchFoodMenus' => fn (): array => $this->fetchMenus(),
                ...$this->meals->all(),
            ],
        );
    }

    /** @return array<string, mixed> */
    private function weeks(): array
    {
        $status = $this->pipelines->run(ShowMenuStatus::class, new MenuStatusQuery());

        return [
            'weeks' => array_map(static fn (TeletalMenu $menu): array => [
                'week' => $menu->week->asString(),
                'dishCount' => count($menu->dishes),
                'days' => $menu->days(),
            ], $this->menus(new TeletalMenusQuery())),
            'status' => $status instanceof BrokenPipe
                ? throw new RuntimeException("The menus' status could not be read", 0, $status->exception)
                : self::statusFields($status),
        ];
    }

    /**
     * @param array<string, mixed> $args
     * @return list<array<string, mixed>>|null
     */
    private function menu(array $args): ?array
    {
        $menu = $this->menus(new TeletalMenusQuery(Arguments::string($args, 'week')))[0] ?? null;

        return $menu === null ? null : array_map(static fn (TeletalDish $dish): array => [
            'day' => $dish->day,
            'code' => $dish->code,
            'name' => $dish->name,
            'named' => $dish->named,
            'price' => $dish->price,
            'category' => $dish->category,
            'menuName' => $dish->menuName,
            'type' => $dish->type === null ? null : strtoupper($dish->type->value),
        ], $menu->dishes);
    }

    /** @return list<TeletalMenu> */
    private function menus(TeletalMenusQuery $query): array
    {
        $menus = $this->pipelines->run(ListTeletalMenus::class, $query);

        return $menus instanceof BrokenPipe
            ? throw new RuntimeException("Teletál's menus could not be read", 0, $menus->exception)
            : $menus->menus;
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>|null
     */
    private function details(array $args): ?array
    {
        $details = $this->pipelines->run(ShowTeletalDish::class, new DishQuery(
            Arguments::string($args, 'week'),
            is_int($args['day'] ?? null) ? $args['day'] : 0,
            Arguments::string($args, 'code'),
        ));

        return match (true) {
            $details instanceof TeletalDetails => [
                'kcal' => $details->kcal(),
                'courses' => array_map(self::courseFields(...), $details->courses),
                'problem' => null,
            ],
            $details instanceof TeletalProblem => ['kcal' => null, 'courses' => [], 'problem' => $details->message],
            $details instanceof TeletalDishNotFound => null,
            $details instanceof BrokenPipe => throw new RuntimeException(
                'The dish could not be read',
                0,
                $details->exception,
            ),
        };
    }

    /**
     * @param array<string, mixed> $args
     * @return list<array<string, mixed>>
     */
    private function orderedDays(array $args): array
    {
        $days = $this->pipelines->run(ListOrderedDays::class, new OrderedDaysQuery(...Arguments::days($args)));
        if ($days instanceof BrokenPipe) {
            throw new RuntimeException('The orders could not be read', 0, $days->exception);
        }

        return array_map(self::orderedDay(...), $days->days);
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    private function lunches(array $args): array
    {
        $lunches = $this->pipelines->run(ListLunches::class, new LunchesQuery(
            Arguments::string($args, 'words'),
            (int) max(0, min(self::MOST_LUNCHES, Arguments::number($args, 'first') ?? 0)),
            (int) max(0, Arguments::number($args, 'skip') ?? 0),
        ));
        if ($lunches instanceof BrokenPipe) {
            throw new RuntimeException('The lunches could not be read', 0, $lunches->exception);
        }

        return [
            'total' => $lunches->total,
            'lunches' => array_map(static fn (Lunch $lunch): array => [
                'day' => $lunch->day->asString(),
                'dish' => self::orderedDish($lunch->dish),
            ], $lunches->some),
        ];
    }

    /** @return array<string, mixed>|null */
    private function lunchToTell(): ?array
    {
        $lunch = $this->pipelines->run(ShowLunchToTell::class, new LunchToTellQuery());

        return match (true) {
            $lunch instanceof BrokenPipe => throw new RuntimeException(
                "Today's lunch could not be read",
                0,
                $lunch->exception,
            ),
            $lunch->ordered === null => null,
            default => self::orderedDay($lunch->ordered),
        };
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    private function recordOrder(array $args): array
    {
        $input = Arguments::input($args);
        $order = $this->pipelines->run(RecordOrder::class, new ConfirmedOrder(
            Arguments::string($input, 'text'),
            Arguments::time($input, 'confirmedAt'),
        ));

        return match (true) {
            $order instanceof RecordedOrder => [
                'weeks' => array_map(
                    static fn (Week $week): string => $week->asString(),
                    $order->confirmation->weeks(),
                ),
                'new' => $order->new,
                'userErrors' => [],
            ],
            $order instanceof UnreadableConfirmation => ['weeks' => null, 'new' => false, 'userErrors' => [[
                'path' => ['input', 'text'],
                'code' => 'UNREADABLE',
                'message' => "The order can't be read: $order->reason.",
            ]]],
            $order instanceof BrokenPipe => throw new RuntimeException(
                'The order could not be kept',
                0,
                $order->exception,
            ),
        };
    }

    /** @return array<string, mixed> */
    private function fetchMenus(): array
    {
        $status = $this->pipelines->run(AskMenus::class, new MenusWish());

        return $status instanceof BrokenPipe
            ? throw new RuntimeException('The fetch could not be asked for', 0, $status->exception)
            : ['status' => self::statusFields($status), 'userErrors' => []];
    }

    /** @return array<string, mixed> */
    private static function statusFields(MenuStatus $status): array
    {
        return [
            'lastFetchAt' => self::timeField($status->lastFetchAt),
            'lastSuccessAt' => self::timeField($status->lastSuccessAt),
            'failingSince' => self::timeField($status->failingSince),
            'problem' => $status->problem === null ? null : [
                'message' => $status->problem->message,
                'whatToDo' => $status->problem->whatToDo,
            ],
            'asked' => $status->asked,
        ];
    }

    /** @return array<string, mixed> */
    private static function orderedDay(OrderedDay $day): array
    {
        return [
            'day' => $day->day->asString(),
            'dishes' => array_map(self::orderedDish(...), $day->dishes),
            'kcal' => $day->kcal(),
            'price' => $day->price(),
        ];
    }

    /** @return array<string, mixed> */
    private static function orderedDish(DayDish $dish): array
    {
        $details = $dish->dish->details;
        $courses = $details->courses ?? [];

        return [
            'code' => $dish->dish->key->code,
            'name' => $dish->name,
            'menu' => $dish->menu,
            'quantity' => $dish->quantity,
            'price' => $dish->price,
            'kcal' => $details?->kcal(),
            'nutrition' => self::nutritionFields($details?->nutrition() ?? new Nutrition()),
            'photo' => array_find(
                array_map(static fn (TeletalCourse $course): ?string => $course->photo, $courses),
                static fn (?string $photo): bool => $photo !== null,
            ),
            'details' => match (true) {
                $details !== null => 'KNOWN',
                $dish->dish->exists => 'PENDING',
                default => 'NONE',
            },
            'courses' => array_map(self::courseFields(...), $courses),
        ];
    }

    /** @return array<string, mixed> */
    private static function courseFields(TeletalCourse $course): array
    {
        return [
            'name' => $course->name,
            'kcal' => $course->kcal,
            'kind' => $course->kind === null ? null : strtoupper($course->kind->value),
            'photo' => $course->photo,
            'allergens' => $course->allergens === null ? null : array_map(
                static fn (Allergen $allergen): string => strtoupper($allergen->value),
                $course->allergens,
            ),
            'ingredients' => $course->ingredients,
            'nutrition' => self::nutritionFields($course->nutrition),
        ];
    }

    /** @return array<string, ?float> */
    private static function nutritionFields(Nutrition $nutrition): array
    {
        return [
            'fat' => $nutrition->fat,
            'saturates' => $nutrition->saturates,
            'carbohydrate' => $nutrition->carbohydrate,
            'sugar' => $nutrition->sugar,
            'fiber' => $nutrition->fiber,
            'protein' => $nutrition->protein,
            'salt' => $nutrition->salt,
        ];
    }

    private static function timeField(?DateTimeImmutable $time): ?string
    {
        return $time?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.v\Z');
    }
}
