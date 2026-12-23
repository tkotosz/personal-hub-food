<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Teletal;

use App\Domain\Confirmation;
use App\Domain\OrderLine;
use App\Domain\UnreadableConfirmation;
use App\Infrastructure\Teletal\ConfirmationText;
use App\Tests\Support\Made;
use App\Tests\Support\Mails;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Unit tests of reading the mail that confirms an order. The orders are invented; only the form is Teletál's. */
final class ConfirmationTextTest extends TestCase
{
    /** @return iterable<string, array{non-empty-list<OrderLine>}> */
    public static function orders(): iterable
    {
        yield 'dishes of some days' => [[
            Made::line('2026-W53', 1, 'A1', 'Bableves', 990),
            Made::line('2026-W53', 1, 'ZR7', 'Sült hal, Rizs', 2290, 2),
            Made::line('2026-W53', 5, 'A1', 'Borsóleves', 990),
        ]];
        yield 'a menu for the whole week' => [[Made::line('2027-W01', null, 'P', 'Menü 1', 10450)]];
        yield 'two weeks' => [[
            Made::line('2026-W53', 7, 'A1', 'Bableves', 990),
            Made::line('2027-W01', 7, 'A1', 'Bableves', 990),
        ]];
        yield 'dishes taken back' => [[
            Made::line('2026-W53', 2, 'A1', 'Bableves', 990, -1),
            Made::line('2026-W53', null, 'P', 'Menü 1', 10450, -2),
        ]];
    }

    /** @param non-empty-list<OrderLine> $lines */
    #[DataProvider('orders')]
    public function testAnOrderIsRead(array $lines): void
    {
        self::assertEquals(
            new Confirmation('1001', $lines),
            new ConfirmationText()->read(Mails::confirming('1001', $lines)),
        );
    }

    public function testATotalForEachWeekIsRead(): void
    {
        $mail = self::changed("\r\n\r\n2. hét", "\r\n\r\n990 Ft\r\n\r\n2. hét");

        self::assertInstanceOf(Confirmation::class, new ConfirmationText()->read($mail));
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function changes(): iterable
    {
        yield 'another total' => ["\r\n1,980 Ft", "\r\n1,981 Ft", "The dishes don't add up to the total"];
        yield 'a dish left out' => [
            "A1\r\n Bableves\r\n 990 Ft\r\n 1\r\n 990 Ft\r\n\r\n",
            '',
            "The dishes don't add up",
        ];
        yield 'no total' => ["\r\n1,980 Ft", '', 'Something in a table'];
        yield 'nothing after the dishes' => [
            "\r\n1,980 Ft\r\n\r\nMegrendelésed további részleteit a honlapon találod.",
            '',
            'It has no total',
        ];
        yield 'a sum that is wrong' => ["1\r\n 990 Ft", "2\r\n 990 Ft", 'Something in a table'];
        yield 'a line of another kind' => ['Kedd', "Kedd\r\n\r\nKedvezmény: 10%", 'Something in a table'];
        yield 'dates of another week' => ['2027.01.11.-', '2027.01.18.-', 'The dates of a week'];
        yield 'dates that are none' => ['2027.01.11.-', 'jövő héten', 'The dates of a week'];
        yield 'no number' => ['megrendelésed száma', 'megrendelésed', 'It has no order number'];
    }

    /** @param non-empty-string $reason */
    #[DataProvider('changes')]
    public function testWhatIsNotUnderstoodIsNotRead(string $from, string $to, string $reason): void
    {
        $read = new ConfirmationText()->read(self::changed($from, $to));

        self::assertInstanceOf(UnreadableConfirmation::class, $read);
        self::assertStringStartsWith($reason, $read->reason);
    }

    public function testAConfirmationOfNothingIsNotRead(): void
    {
        $read = new ConfirmationText()->read('A megrendelésed száma: 1001. A következő ételeket rendelted meg:');

        self::assertEquals(new UnreadableConfirmation('It has no dish'), $read);
    }

    /** An order of a dish in week 1 and one in week 2, with something changed in its mail. */
    private static function changed(string $from, string $to): string
    {
        $mail = Mails::confirming('1001', [
            Made::line('2027-W01', 2, 'A1', 'Bableves', 990),
            Made::line('2027-W02', 2, 'A2', 'Borsóleves', 990),
        ]);
        self::assertStringContainsString($from, $mail);

        return str_replace($from, $to, $mail);
    }
}
