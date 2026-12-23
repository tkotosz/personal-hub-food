<?php

declare(strict_types=1);

namespace App\Domain;

use Normalizer;

use function Safe\preg_replace;

/** Something the owner eats: its values are for 100 grams, a piece or a portion (`FoodUnit`). */
final readonly class Food
{
    /**
     * @param list<string> $otherNames what the owner calls it too
     * @param string $source where the values come from, such as the label
     */
    public function __construct(
        public string $id,
        public string $name,
        public array $otherNames,
        public FoodUnit $unit,
        public FoodValues $values,
        public string $source,
    ) {
    }

    /** What so much of it holds: grams, pieces or portions. */
    public function amount(float $amount): FoodValues
    {
        return $this->values->times($amount / $this->unit->basis());
    }

    /** Whether each of the words is in one of its names, small letters and accents aside. */
    public function isFoundBy(string $words): bool
    {
        $names = self::plain(implode(' | ', [$this->name, ...$this->otherNames]));

        return array_all(
            array_filter(explode(' ', self::plain($words)), static fn (string $word): bool => $word !== ''),
            static fn (string $word): bool => str_contains($names, $word),
        );
    }

    /** A name both are called by, small letters and accents aside; null when there is none. */
    public function sharedName(self $other): ?string
    {
        $names = array_map(self::plain(...), [$other->name, ...$other->otherNames]);

        return array_find(
            [$this->name, ...$this->otherNames],
            static fn (string $name): bool => in_array(self::plain($name), $names, true),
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
