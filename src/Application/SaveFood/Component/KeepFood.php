<?php

declare(strict_types=1);

namespace App\Application\SaveFood\Component;

use App\Application\SaveFood\Data\FoodEntry;
use App\Domain\Food;
use App\Domain\FoodNotFound;
use App\Domain\Foods;
use App\Domain\FoodUnit;
use App\Domain\InvalidValue;
use App\Domain\NameTaken;
use App\Domain\Words;
use Psr\Clock\ClockInterface;

/** A name is one food's only, so that a word finds what is meant. The store can be down: that throws. */
final readonly class KeepFood
{
    /** nothing eaten has more: 100 g of pure fat */
    private const float MOST_KCAL_IN_100_GRAMS = 900;

    public function __construct(private Foods $foods, private ClockInterface $clock)
    {
    }

    public function __invoke(FoodEntry $entry): Food|FoodNotFound|NameTaken|InvalidValue
    {
        if ($entry->id !== null && $this->foods->find($entry->id) === null) {
            return new FoodNotFound();
        }
        $name = trim($entry->name);
        if ($name === '' || mb_strlen($name) > 200) {
            return new InvalidValue('name');
        }
        if (
            !$entry->values->arePossible()
            || ($entry->unit === FoodUnit::Gram && $entry->values->kcal > self::MOST_KCAL_IN_100_GRAMS)
        ) {
            return new InvalidValue('kcal');
        }
        $food = new Food(
            $entry->id ?? $this->foods->newId($this->clock->now()),
            $name,
            array_values(array_filter(
                array_map(trim(...), $entry->otherNames),
                static fn (string $other): bool => $other !== '' && Words::plain($other) !== Words::plain($name),
            )),
            $entry->unit,
            $entry->values,
            trim($entry->source),
        );
        foreach ($this->foods->all() as $other) {
            $shared = $other->id === $food->id ? null : $food->sharedName($other);
            if ($shared !== null) {
                return new NameTaken($shared, $other->id);
            }
        }
        $this->foods->save($food);

        return $food;
    }
}
