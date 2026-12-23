<?php

declare(strict_types=1);

namespace App\Infrastructure\Teletal;

use App\Domain\Confirmation;
use App\Domain\Confirmations;
use App\Domain\Day;
use App\Domain\OrderLine;
use App\Domain\UnreadableConfirmation;
use App\Domain\Week;

use function Safe\preg_match;
use function Safe\preg_replace;
use function Safe\preg_split;

/**
 * The text of the mail in which Teletál confirms an order, its blocks apart by a blank line: the order's number, then
 * for each week its number and dates, the name and address, and a table for each day ("Hétfő") or for the menus of the
 * whole week ("Menü"). A dish is five lines: code, name, price, quantity, sum. The tables end with a total.
 *
 * All of it is understood or none is taken: an unknown part of a table, a sum or a total that is not right.
 */
final readonly class ConfirmationText implements Confirmations
{
    /** the titles of the tables: a day, or null for the whole week */
    private const array TABLES = [
        'hetfo' => 1, 'kedd' => 2, 'szerda' => 3, 'csutortok' => 4, 'pentek' => 5, 'szombat' => 6, 'vasarnap' => 7,
        'menu' => null,
    ];
    private const string COLUMNS = 'kod megnevezes egysegar db osszesen';

    public function read(string $text): Confirmation|UnreadableConfirmation
    {
        $number = null;
        $weekNumber = null;
        $week = null;
        $day = null;
        $inTable = false;
        $lines = [];
        $sum = 0;
        $sinceTotal = 0;
        $open = false;
        foreach (self::blocks($text) as $block) {
            $line = implode(' ', $block);
            if ($number === null) {
                $number = self::find('/megrendelésed száma:\s*(\d+)/iu', $line);
                continue;
            }
            $newWeek = self::find('/^(\d{1,2})\.\s*hét$/iu', $line);
            if ($newWeek !== null) {
                [$weekNumber, $week, $inTable] = [(int) $newWeek, null, false];
                continue;
            }
            if ($weekNumber !== null && $week === null) {
                $week = self::weekFrom($line);
                if ($week === null || $week->number !== $weekNumber) {
                    return new UnreadableConfirmation('The dates of a week are not as expected');
                }
                continue;
            }
            if (array_key_exists(PlainText::plain($line), self::TABLES)) {
                [$day, $inTable] = [self::TABLES[PlainText::plain($line)], true];
                continue;
            }
            if (!$inTable || PlainText::plain($line) === self::COLUMNS) {
                continue; // a name, an address, a greeting: nothing that is ordered
            }
            $total = count($block) === 1 ? self::forints($line) : null;
            if ($total !== null) {
                if ($total !== $sinceTotal && $total !== $sum) {
                    return new UnreadableConfirmation("The dishes don't add up to the total");
                }
                [$sinceTotal, $open, $inTable] = [0, false, false];
                continue;
            }
            $dish = $week === null ? null : self::dish($block, $week, $day);
            if ($dish === null) {
                return new UnreadableConfirmation('Something in a table is no dish as expected');
            }
            $lines[] = $dish;
            $sum += $dish->price();
            $sinceTotal += $dish->price();
            $open = true;
        }

        return match (true) {
            $number === null => new UnreadableConfirmation('It has no order number'),
            $lines === [] => new UnreadableConfirmation('It has no dish'),
            $open => new UnreadableConfirmation('It has no total'),
            default => new Confirmation($number, $lines),
        };
    }

    /** @return list<non-empty-list<string>> the blocks, each its lines with something in them */
    private static function blocks(string $text): array
    {
        $blocks = [];
        foreach (preg_split('/\n[^\S\n]*\n/u', str_replace(["\r\n", "\r"], "\n", $text)) as $block) {
            $lines = array_values(array_filter(
                array_map(PlainText::oneLine(...), explode("\n", $block)),
                static fn (string $line): bool => $line !== '',
            ));
            if ($lines !== []) {
                $blocks[] = $lines;
            }
        }

        return $blocks;
    }

    /** "2027.01.04.-2027.01.10." is a week when it starts with its Monday. */
    private static function weekFrom(string $dates): ?Week
    {
        $monday = Day::from(str_replace('.', '-', self::find('/^(\d{4}\.\d{2}\.\d{2})\.\s*-/', $dates) ?? ''));
        if (!$monday instanceof Day) {
            return null;
        }
        $week = Week::of($monday);

        return $week->day(1)->equals($monday) ? $week : null;
    }

    /** @param non-empty-list<string> $block */
    private static function dish(array $block, Week $week, ?int $day): ?OrderLine
    {
        if (count($block) < 5 || preg_match('/^[A-Z0-9][A-Z0-9-]{0,15}$/D', $block[0]) !== 1) {
            return null;
        }
        // a long name may be broken into lines
        $name = implode(' ', array_slice($block, 1, -3));
        [$unit, $quantity, $sum] = array_slice($block, -3);
        $price = self::forints($unit);
        if ($price === null || preg_match('/^-?[1-9]\d{0,2}$/D', $quantity) !== 1) {
            return null;
        }
        $line = new OrderLine($week, $day, $block[0], $name, $price, (int) $quantity);

        return $line->price() === self::forints($sum) ? $line : null;
    }

    /** "9,215 Ft" is 9215. */
    private static function forints(string $text): ?int
    {
        $amount = self::find('/^(-?\d[\d ,.]*)\s*Ft$/iu', $text);

        return $amount === null ? null : (int) preg_replace('/[ ,.]/', '', $amount);
    }

    /** What a pattern's one group finds. */
    private static function find(string $pattern, string $text): ?string
    {
        return preg_match($pattern, $text, $found) === 1 ? $found[1] ?? null : null;
    }
}
