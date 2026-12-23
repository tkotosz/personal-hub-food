<?php

declare(strict_types=1);

namespace App\Domain;

/** What Teletál's page for a dish says: its courses. There are none when the page has no calories, or they don't add up. */
final readonly class TeletalDetails
{
    /** @param list<TeletalCourse> $courses */
    public function __construct(public array $courses)
    {
    }

    /** What the whole dish holds. */
    public function nutrition(): Nutrition
    {
        $sum = null;
        foreach ($this->courses as $course) {
            $sum = $sum?->plus($course->nutrition) ?? $course->nutrition;
        }

        return $sum ?? new Nutrition();
    }

    /** What a portion holds, as the meals count it; null when the calories are not known. */
    public function values(): ?FoodValues
    {
        $kcal = $this->kcal();
        $nutrition = $this->nutrition();

        return $kcal === null
            ? null
            : new FoodValues($kcal, $nutrition->protein, $nutrition->carbohydrate, $nutrition->fat);
    }

    /** The calories of the whole dish, or null when they are not known. */
    public function kcal(): ?float
    {
        return $this->courses === []
            ? null
            : round(array_sum(array_map(static fn (TeletalCourse $course): float => $course->kcal, $this->courses)), 1);
    }
}
