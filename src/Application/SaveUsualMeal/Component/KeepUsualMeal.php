<?php

declare(strict_types=1);

namespace App\Application\SaveUsualMeal\Component;

use App\Application\SaveUsualMeal\Data\UsualMealEntry;
use App\Domain\Food;
use App\Domain\FoodNotFound;
use App\Domain\Foods;
use App\Domain\InvalidValue;
use App\Domain\NameTaken;
use App\Domain\UsualMeal;
use App\Domain\UsualMealNotFound;
use App\Domain\Words;
use Psr\Clock\ClockInterface;

/** The store can be down: that throws. */
final readonly class KeepUsualMeal
{
    public function __construct(private Foods $foods, private ClockInterface $clock)
    {
    }

    public function __invoke(
        UsualMealEntry $entry,
    ): UsualMeal|FoodNotFound|UsualMealNotFound|NameTaken|InvalidValue {
        $others = $this->foods->usualMeals();
        if (
            $entry->id !== null
            && !array_any($others, static fn (UsualMeal $meal): bool => $meal->id === $entry->id)
        ) {
            return new UsualMealNotFound();
        }
        $name = trim($entry->name);
        if ($name === '' || mb_strlen($name) > 200) {
            return new InvalidValue('name');
        }
        if ($entry->foods === []) {
            return new InvalidValue('foods');
        }
        foreach ($entry->foods as $amount) {
            if ($amount->amount <= 0) {
                return new InvalidValue('amount');
            }
            if ($this->foods->find($amount->foodId) === null) {
                return new FoodNotFound();
            }
        }
        foreach ($others as $other) {
            if ($other->id !== $entry->id && Words::plain($other->name) === Words::plain($name)) {
                return new NameTaken($name, $other->id);
            }
        }
        $meal = new UsualMeal($entry->id ?? $this->foods->newId($this->clock->now()), $name, $entry->foods);
        $this->foods->saveUsualMeal($meal);

        return $meal;
    }
}
