<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\OrderLine;

/** Invented orders in the form of the mail in which Teletál confirms one, as the mail service gives its text. */
final readonly class Mails
{
    private const array TABLES = [
        0 => 'Menü', 1 => 'Hétfő', 2 => 'Kedd', 3 => 'Szerda', 4 => 'Csütörtök', 5 => 'Péntek', 6 => 'Szombat',
        7 => 'Vasárnap',
    ];

    /** @param list<OrderLine> $lines */
    public static function confirming(string $number, array $lines): string
    {
        $blocks = ["A megrendelésed száma: $number. A következő ételeket rendelted meg tőlünk:"];
        $total = 0;
        [$week, $day] = [null, null];
        foreach ($lines as $line) {
            if ($line->week->asString() !== $week) {
                [$week, $day] = [$line->week->asString(), null];
                $date = static fn (int $day): string => str_replace('-', '.', $line->week->day($day)->asString());
                array_push(
                    $blocks,
                    "{$line->week->number}. hét",
                    "{$date(1)}.-{$date(7)}.",
                    'Minta Márta',
                    "1234 Mintaváros\r\nMinta utca 5.",
                );
            }
            if (($line->day ?? 0) !== $day) {
                $day = $line->day ?? 0;
                array_push($blocks, self::TABLES[$day], "Kód\r\n Megnevezés\r\n Egységár\r\n Db\r\n Összesen");
            }
            $blocks[] = implode("\r\n ", [
                $line->code,
                $line->name,
                "$line->unitPrice Ft",
                (string) $line->quantity,
                "{$line->price()} Ft",
            ]);
            $total += $line->price();
        }
        array_push($blocks, number_format($total) . ' Ft', 'Megrendelésed további részleteit a honlapon találod.');

        return implode("\r\n\r\n", $blocks) . "\r\n";
    }
}
