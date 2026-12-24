<?php

declare(strict_types=1);

namespace App\Domain;

use Normalizer;

use function Safe\preg_replace;

/** Words somebody looks for; blank ones are in everything. */
final readonly class Words
{
    public function __construct(private string $words)
    {
    }

    /**
     * Whether each of the words is in one of the names, small letters and accents aside.
     *
     * @param list<string> $names
     */
    public function areIn(array $names): bool
    {
        $names = self::plain(implode(' | ', $names));

        return array_all(
            array_filter(explode(' ', self::plain($this->words)), static fn (string $word): bool => $word !== ''),
            static fn (string $word): bool => str_contains($names, $word),
        );
    }

    /** Small letters, without accents: names are compared so. */
    public static function plain(string $text): string
    {
        $small = mb_strtolower(trim($text));
        $apart = Normalizer::normalize($small, Normalizer::FORM_D);

        return preg_replace('/\p{Mn}/u', '', is_string($apart) ? $apart : $small);
    }
}
