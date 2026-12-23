<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ListFoods\Data\FoodsQuery;
use App\Application\ListFoods\Data\FoodTable;
use App\Application\ListFoods\ListFoods;
use App\Application\RemoveFood\Data\FoodToRemove;
use App\Application\RemoveFood\Data\RemovedFood;
use App\Application\RemoveFood\RemoveFood;
use App\Application\RemoveUsualMeal\Data\RemovedUsualMeal;
use App\Application\RemoveUsualMeal\Data\UsualMealToRemove;
use App\Application\RemoveUsualMeal\RemoveUsualMeal;
use App\Application\SaveFood\Data\FoodEntry;
use App\Application\SaveFood\SaveFood;
use App\Application\SaveUsualMeal\Data\UsualMealEntry;
use App\Application\SaveUsualMeal\SaveUsualMeal;
use App\Domain\Food;
use App\Domain\FoodAmount;
use App\Domain\FoodInUse;
use App\Domain\FoodUnit;
use App\Domain\FoodValues;
use App\Domain\InvalidValue;
use App\Domain\NameTaken;
use App\Domain\UsualMeal;
use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps about the table of foods and the usual meals, shared by features/foods.feature and save_meal.feature. */
final class FoodsContext implements Context
{
    private ?object $saved = null;

    public function __construct(private readonly Pipelines $pipelines)
    {
    }

    #[Given('these foods:')]
    public function foods(TableNode $foods): void
    {
        foreach ($foods->getHash() as $food) {
            $grams = static fn (string $name): ?float => ($food[$name] ?? '') === '' ? null : (float) $food[$name];
            $this->save(null, $food['name'], $food['unit'], new FoodValues(
                (float) $food['kcal'],
                $grams('protein'),
                $grams('carbohydrate'),
                $grams('fat'),
            ), $food['other names'] ?? '');
            Assert::isInstanceOf($this->saved, Food::class);
        }
    }

    #[When('/^a food "([^"]*)" is told, in (\w+), with (-?\d+) kcal$/')]
    public function isTold(string $name, string $unit, string $kcal): void
    {
        $this->save(null, $name, $unit, new FoodValues((float) $kcal));
    }

    #[When('the food :name is corrected to :kcal kcal')]
    public function isCorrected(string $name, string $kcal): void
    {
        $food = $this->food($name);
        $this->save($food->id, $food->name, $food->unit->value, new FoodValues((float) $kcal));
        Assert::isInstanceOf($this->saved, Food::class);
    }

    #[Given('/^the usual meal "([^"]+)" of ([\d.]+) (\w+) and ([\d.]+) (\w+)$/')]
    #[When('/^the usual meal "([^"]+)" is ([\d.]+) (\S+) and ([\d.]+) (\S+)$/')]
    public function usualMeal(string $name, string $amount, string $food, string $otherAmount, string $other): void
    {
        $saved = $this->pipelines->run(SaveUsualMeal::class, new UsualMealEntry(null, $name, [
            new FoodAmount($this->food($food)->id, (float) $amount),
            new FoodAmount($this->food($other)->id, (float) $otherAmount),
        ]));
        Assert::isInstanceOf($saved, UsualMeal::class);
    }

    #[When('the usual meal :name is forgotten')]
    public function isForgotten(string $name): void
    {
        $meal = array_find($this->table()->usualMeals, static fn (UsualMeal $one): bool => $one->name === $name);
        Assert::notNull($meal);
        Assert::isInstanceOf(
            $this->pipelines->run(RemoveUsualMeal::class, new UsualMealToRemove($meal->id)),
            RemovedUsualMeal::class,
        );
    }

    #[When('the food :name is removed')]
    public function isRemoved(string $name): void
    {
        Assert::isInstanceOf($this->remove($name), RemovedFood::class);
    }

    #[Then('the food :name can\'t be removed: it is part of :meal')]
    public function isInUse(string $name, string $meal): void
    {
        Assert::eq($this->remove($name), new FoodInUse($meal));
    }

    #[Then('/^"([^"]*)" finds "([^"]*)"$/')]
    public function finds(string $words, string $names): void
    {
        $found = array_map(static fn (Food $food): string => $food->name, $this->table($words)->found);
        Assert::same(implode(', ', $found), $names);
    }

    #[Then('the food :name has :kcal kcal')]
    public function has(string $name, int $kcal): void
    {
        Assert::same($this->food($name)->values->kcal, (float) $kcal);
    }

    #[Then('the usual meals are :names')]
    public function usualMealsAre(string $names): void
    {
        Assert::same(implode(', ', array_map(
            static fn (UsualMeal $meal): string => $meal->name,
            $this->table()->usualMeals,
        )), $names);
    }

    #[Then('another usual meal :name is refused')]
    public function anotherIsRefused(string $name): void
    {
        Assert::isInstanceOf($this->pipelines->run(SaveUsualMeal::class, new UsualMealEntry(null, $name, [
            new FoodAmount($this->food('Egg')->id, 1),
        ])), NameTaken::class);
    }

    #[Then('/^the food is refused: (\w+)$/')]
    public function isRefused(string $what): void
    {
        Assert::eq($this->saved, new InvalidValue($what));
    }

    #[Then('the food is refused: taken by :name')]
    public function isTaken(string $name): void
    {
        Assert::isInstanceOf($this->saved, NameTaken::class);
        Assert::same($this->saved->id, $this->food($name)->id);
    }

    private function save(?string $id, string $name, string $unit, FoodValues $values, string $others = ''): void
    {
        $this->saved = $this->pipelines->run(SaveFood::class, new FoodEntry(
            $id,
            $name,
            explode(', ', $others),
            FoodUnit::from($unit),
            $values,
            'the label',
        ));
    }

    private function remove(string $name): object
    {
        return $this->pipelines->run(RemoveFood::class, new FoodToRemove($this->food($name)->id));
    }

    private function food(string $name): Food
    {
        $food = array_find($this->table()->all, static fn (Food $one): bool => $one->name === $name);
        Assert::notNull($food, "There is no food $name");

        return $food;
    }

    private function table(string $words = ''): FoodTable
    {
        $table = $this->pipelines->run(ListFoods::class, new FoodsQuery($words));
        Assert::isInstanceOf($table, FoodTable::class);

        return $table;
    }
}
