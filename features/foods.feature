Feature: Keep my own table of foods
  In order to say what I ate in a few words
  As the owner
  I want the foods I eat with their calories, under the names I call them by

  Rules:
    - A name belongs to one food only, small letters and accents aside.
    - A food that is part of a usual meal can't be removed.

  Background:
    Given these foods:
      | name       | other names          | unit    | kcal |
      | Túró       | curd, túró félzsíros | gram    | 140  |
      | Egg        | tojás                | piece   | 80   |
      | Fried eggs |                      | portion | 250  |

  Scenario Outline: Foods are found by any of their names
    Then "<words>" finds "<foods>"

    Examples:
      | words     | foods                 |
      |           | Egg, Fried eggs, Túró |
      | turo      | Túró                  |
      | TOJÁS     | Egg                   |
      | egg fried | Fried eggs            |
      | felzsiros | Túró                  |
      | cheese    |                       |

  Scenario: A food is corrected
    When the food "Egg" is corrected to 85 kcal
    Then the food "Egg" has 85 kcal

  Scenario Outline: What can't be is refused
    When a food "<name>" is told, in <unit>, with <kcal> kcal
    Then the food is refused: <why>

    Examples:
      | name  | unit    | kcal   | why          |
      |       | gram    | 100    | name         |
      | Tojas | piece   | 100    | taken by Egg |
      | Oil   | gram    | 901    | kcal         |
      | Feast | portion | 100000 | kcal         |
      | Air   | gram    | -1     | kcal         |

  Scenario: A usual meal
    When the usual meal "Breakfast" is 2 Egg and 150 Túró
    Then the usual meals are "Breakfast"
    And another usual meal "breakfast" is refused
    And the food "Egg" can't be removed: it is part of "Breakfast"
    When the usual meal "Breakfast" is forgotten
    And the food "Egg" is removed
    Then "" finds "Fried eggs, Túró"
