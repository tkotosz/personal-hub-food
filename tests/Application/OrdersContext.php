<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ListLunches\Data\Lunch;
use App\Application\ListLunches\Data\Lunches;
use App\Application\ListLunches\Data\LunchesQuery;
use App\Application\ListLunches\ListLunches;
use App\Application\ListOrderedDays\Data\DayDish;
use App\Application\ListOrderedDays\Data\OrderedDay;
use App\Application\ListOrderedDays\Data\OrderedDays;
use App\Application\ListOrderedDays\Data\OrderedDaysQuery;
use App\Application\ListOrderedDays\ListOrderedDays;
use App\Application\LookUpDish\Data\LookedUp;
use App\Application\LookUpDish\Data\LookUpNext;
use App\Application\LookUpDish\Error\NothingToLookUp;
use App\Application\LookUpDish\LookUpDish;
use App\Application\RecordOrder\Data\ConfirmedOrder;
use App\Application\RecordOrder\Data\RecordedOrder;
use App\Application\RecordOrder\RecordOrder;
use App\Domain\TeletalCourse;
use App\Domain\TeletalDetails;
use App\Domain\UnreadableConfirmation;
use App\Infrastructure\InMemory\InMemoryNotices;
use App\Infrastructure\InMemory\InMemoryTeletal;
use App\Tests\Support\Made;
use App\Tests\Support\Mails;
use App\Tests\Support\TestClock;
use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

use function Safe\preg_match;

/** The steps about orders, shared by several features: RecordOrder, LookUpDish, ListOrderedDays, ListLunches. */
final class OrdersContext implements Context
{
    private const array DAYS = [
        'week' => null, 'Monday' => 1, 'Tuesday' => 2, 'Wednesday' => 3, 'Thursday' => 4, 'Friday' => 5,
    ];

    private ?object $recorded = null;

    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly InMemoryTeletal $teletal,
        private readonly InMemoryNotices $notices,
        private readonly TestClock $clock,
    ) {
    }

    #[Given('Teletál confirmed the order :number:')]
    #[When('Teletál confirms the order :number:')]
    public function confirms(string $number, TableNode $lines): void
    {
        $read = [];
        foreach ($lines->getHash() as $line) {
            $read[] = Made::line(
                $line['week'],
                self::DAYS[$line['day']],
                $line['code'],
                $line['dish'],
                (int) $line['price'],
                (int) $line['portions'],
            );
        }
        $this->record(Mails::confirming($number, $read));
        Assert::isInstanceOf($this->recorded, RecordedOrder::class);
        $this->clock->pass(1);
    }

    #[When('Teletál sends a mail that says :text')]
    public function sends(string $text): void
    {
        $this->record($text);
    }

    #[Given('Teletál has these dishes:')]
    public function hasDishes(TableNode $dishes): void
    {
        foreach ($dishes->getHash() as $dish) {
            $courses = [];
            foreach (explode(', ', $dish['courses']) as $course) {
                Assert::same(preg_match('/^(.+) (\d+)$/', $course, $parts), 1);
                $courses[] = new TeletalCourse($parts[1] ?? '', (float) ($parts[2] ?? 0), null, null, null, null);
            }
            $day = self::DAYS[$dish['day']];
            $this->teletal->dishes["{$dish['week']} $day:{$dish['code']}"] = new TeletalDetails($courses);
        }
    }

    #[Given('Teletál has no dish :dish')]
    public function hasNoDish(string $dish): void
    {
        unset($this->teletal->dishes[$dish]);
    }

    #[Given('/^(\d+) dish(?:es)? (?:is|are|were) looked up$/')]
    public function areLookedUp(int $many): void
    {
        for ($i = 0; $i < $many; ++$i) {
            $lookedUp = $this->pipelines->run(LookUpDish::class, new LookUpNext());
            Assert::isInstanceOfAny($lookedUp, [LookedUp::class, NothingToLookUp::class]);
        }
    }

    #[Then('nothing is left to look up')]
    public function nothingIsLeft(): void
    {
        Assert::isInstanceOf($this->pipelines->run(LookUpDish::class, new LookUpNext()), NothingToLookUp::class);
    }

    #[Then('the order is new')]
    public function isNew(): void
    {
        Assert::isInstanceOf($this->recorded, RecordedOrder::class);
        Assert::true($this->recorded->new);
    }

    #[Then('the order was kept before')]
    public function wasKeptBefore(): void
    {
        Assert::isInstanceOf($this->recorded, RecordedOrder::class);
        Assert::false($this->recorded->new);
    }

    #[Then('the order is not kept, because :reason')]
    public function isNotKept(string $reason): void
    {
        Assert::isInstanceOf($this->recorded, UnreadableConfirmation::class);
        Assert::same($this->recorded->reason, $reason);
    }

    #[Then('the owner is told :title')]
    public function ownerIsTold(string $title): void
    {
        Assert::same(array_first($this->notices->told)?->title, $title);
    }

    #[Then('the owner was told once')]
    public function ownerWasToldOnce(): void
    {
        Assert::count($this->notices->told, 1);
    }

    #[Then('the ordered days are:')]
    public function daysAre(TableNode $expected): void
    {
        $rows = $expected->getHash();
        $withKcal = isset($rows[0]['kcal']);
        Assert::same(array_map(static fn (OrderedDay $day): array => [
            'day' => $day->day->asString(),
            'dishes' => implode(', ', array_map(static fn (DayDish $dish): string => $dish->name, $day->dishes)),
            'price' => (string) $day->price(),
            ...($withKcal ? ['kcal' => (string) $day->kcal()] : []),
        ], $this->days('2026-12-01', '2027-01-31')), $rows);
    }

    #[Then('the days ordered from :from through :through are :days')]
    public function daysFromAre(string $from, string $through, string $days): void
    {
        Assert::same(implode(', ', array_map(
            static fn (OrderedDay $day): string => $day->day->asString(),
            $this->days($from, $through),
        )), $days);
    }

    #[Then('the calories of :day are :kcal')]
    public function caloriesAre(string $day, int $kcal): void
    {
        $days = $this->days($day, $day);
        Assert::count($days, 1);
        Assert::same($days[0]->kcal(), (float) $kcal);
    }

    #[Then('the lunches with :words are:')]
    public function lunchesAre(string $words, TableNode $expected): void
    {
        Assert::same(array_map(static fn (Lunch $lunch): array => [
            'day' => $lunch->day->asString(),
            'dish' => $lunch->dish->name,
        ], $this->lunches(new LunchesQuery($words))->some), $expected->getHash());
    }

    #[Then('there is no lunch with :words')]
    public function isNoLunch(string $words): void
    {
        Assert::same($this->lunches(new LunchesQuery($words))->total, 0);
    }

    #[Then('/^(\d+) of the (\d+) lunches after the first(?: (\d+))? are "([^"]+)"$/')]
    public function someLunchesAre(string $first, string $total, string $skip, string $dishes): void
    {
        $lunches = $this->lunches(new LunchesQuery('', (int) $first, $skip === '' ? 1 : (int) $skip));
        Assert::same($lunches->total, (int) $total);
        Assert::same(
            implode(', ', array_map(static fn (Lunch $lunch): string => $lunch->dish->name, $lunches->some)),
            $dishes,
        );
    }

    private function lunches(LunchesQuery $query): Lunches
    {
        $lunches = $this->pipelines->run(ListLunches::class, $query);
        Assert::isInstanceOf($lunches, Lunches::class);

        return $lunches;
    }

    /** @return list<OrderedDay> */
    private function days(string $from, string $through): array
    {
        $days = $this->pipelines->run(
            ListOrderedDays::class,
            new OrderedDaysQuery(Made::day($from), Made::day($through)),
        );
        Assert::isInstanceOf($days, OrderedDays::class);

        return $days->days;
    }

    private function record(string $text): void
    {
        $this->recorded = $this->pipelines->run(RecordOrder::class, new ConfirmedOrder($text, $this->clock->now()));
    }
}
