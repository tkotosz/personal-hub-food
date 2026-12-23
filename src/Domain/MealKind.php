<?php

declare(strict_types=1);

namespace App\Domain;

/** The meals of a day. A day has each at most once; all its snacks are one. */
enum MealKind: string
{
    case Breakfast = 'breakfast';
    case Lunch = 'lunch';
    case Dinner = 'dinner';
    case Snack = 'snack';

    /** the meals a day usually has */
    public const array USUAL = [self::Breakfast, self::Lunch, self::Dinner];
}
