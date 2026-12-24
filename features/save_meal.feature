Feature: Tell what was eaten
  In order to know the calories of my days
  As the owner
  I want to say in a few words what a meal was

  Rules:
    - A lunch from Teletál counts when I say that I ate it, or by itself once its day is over: one portion of each dish.
    - More told with it says that it was eaten.
    - A meal is a list of foods with their amounts, a usual meal, dishes from Teletál, or a name with its calories.
    - A usual meal is one line, however many portions of it.
    - A meal keeps the calories it was told with, whatever happens to the food later.
    - Of a day to come nothing can be told.

  # The day is Wednesday, 2026-12-16: week 51
  Background:
    Given these foods:
      | name    | unit    | kcal | protein | carbohydrate | fat |
      | Oatmeal | gram    | 370  | 13      | 60           | 7   |
      | Milk    | gram    | 50   | 3.4     | 4.8          | 1.5 |
      | Egg     | piece   | 80   | 7       | 0.5          | 5.5 |
      | Pancake | portion | 450  |         |              |     |
    And the usual meal "Porridge" of 60 Oatmeal and 200 Milk
    And Teletál has these dishes:
      | week     | day       | code | courses                 |
      | 2026-W51 | Tuesday   | A1   | Pea soup 150            |
      | 2026-W51 | Wednesday | P    | Bean soup 200, Rice 300 |
      | 2026-W51 | Wednesday | S    | Cake 400                |
    And Teletál confirmed the order 1001:
      | week     | day       | code | dish            | price | portions |
      | 2026-W51 | Tuesday   | A1   | Pea soup        | 900   | 1        |
      | 2026-W51 | Wednesday | P    | Bean soup, Rice | 2000  | 1        |
      | 2026-W51 | Wednesday | S    | Cake            | 700   | 3        |
      | 2026-W51 | Thursday  | P    | Corn soup       | 2000  | 1        |

  Scenario: The ordered lunch counts by itself once its day is over, one portion of each dish
    Given 4 dishes are looked up
    Then the food days from "2026-12-15" through "2026-12-17" are:
      | day        | meals               | kcal | missing                  |
      | 2026-12-15 | lunch: Pea soup 150 | 150  | breakfast, dinner        |
      | 2026-12-16 |                     | 0    | breakfast, lunch, dinner |
      | 2026-12-17 |                     | 0    |                          |
    And the lunch to tell of is "Bean soup, Rice, Cake"

  Scenario: Today's lunch was eaten
    Given 4 dishes are looked up
    When I say that lunch on "2026-12-16" was 1 of the dish P
    Then the food days from "2026-12-16" through "2026-12-16" are:
      | day        | meals                      | kcal | missing           |
      | 2026-12-16 | lunch: Bean soup, Rice 500 | 500  | breakfast, dinner |
    And there is no lunch to tell of
    When I take back what I said of the lunch on "2026-12-16"
    Then the lunch to tell of is "Bean soup, Rice, Cake"

  Scenario: Today's lunch was skipped: there is nothing more to tell of it
    When I say that nothing was eaten for lunch on "2026-12-16"
    Then there is no lunch to tell of

  Scenario: More with today's lunch: it was eaten
    Given 4 dishes are looked up
    When I add 1 Egg to the lunch on "2026-12-16"
    Then the food days from "2026-12-16" through "2026-12-16" are:
      | day        | meals                                          | kcal | missing           |
      | 2026-12-16 | lunch: Bean soup, Rice 500 + Cake 400 + Egg 80 | 980  | breakfast, dinner |

  Scenario: A lunch whose calories are not known yet
    Then the food days from "2026-12-15" through "2026-12-15" are:
      | day        | meals             | kcal | missing           |
      | 2026-12-15 | lunch: Pea soup ? | 0    | breakfast, dinner |
    And the calories of that day are not all known

  Scenario: Foods, a usual meal and something eaten once
    When I say that breakfast on "2026-12-16" was the usual "Porridge", 2 Egg
    And I say that dinner on "2026-12-16" was "A slice of a birthday cake" with 350 kcal
    And I add 1 Pancake to the dinner on "2026-12-16"
    And 4 dishes are looked up
    Then the food days from "2026-12-16" through "2026-12-16" are:
      | day        | meals                                                                                   | kcal | missing |
      | 2026-12-16 | breakfast: Porridge 322 + Egg 160; dinner: A slice of a birthday cake 350 + Pancake 450 | 1282 | lunch   |

  Scenario: Two portions of a usual meal are one line
    When I say that breakfast on "2026-12-16" was 2 of the usual "Porridge"
    And the food "Oatmeal" is corrected to 100 kcal
    Then the food days from "2026-12-16" through "2026-12-16" are:
      | day        | meals                   | kcal | missing       |
      | 2026-12-16 | breakfast: Porridge 644 | 644  | lunch, dinner |

  Scenario: The meals of today nobody told of yet
    Then today "breakfast, lunch, dinner" are missing
    When I say that nothing was eaten for lunch on "2026-12-16"
    And I say that dinner on "2026-12-16" was 2 Egg
    Then today "breakfast" is missing

  Scenario: The lunch was skipped, and then it was not
    When I say that nothing was eaten for lunch on "2026-12-15"
    Then the food days from "2026-12-15" through "2026-12-15" are:
      | day        | meals          | kcal | missing           |
      | 2026-12-15 | lunch: nothing | 0    | breakfast, dinner |
    When I take back what I said of the lunch on "2026-12-15"
    And 4 dishes are looked up
    Then the food days from "2026-12-15" through "2026-12-15" are:
      | day        | meals               | kcal | missing           |
      | 2026-12-15 | lunch: Pea soup 150 | 150  | breakfast, dinner |

  Scenario: Half of the lunch, and the rest another day
    When I say that lunch on "2026-12-15" was 0.5 of the dish A1
    And I say that dinner on "2026-12-16" was 0.5 of the dish A1 of "2026-12-15"
    And I say that lunch on "2026-12-16" was 1 of the dish P
    # Teletál's calories come later: the meals have them then
    And 4 dishes are looked up
    Then the food days from "2026-12-15" through "2026-12-16" are:
      | day        | meals                                           | kcal | missing           |
      | 2026-12-15 | lunch: Pea soup 75                              | 75   | breakfast, dinner |
      | 2026-12-16 | lunch: Bean soup, Rice 500; dinner: Pea soup 75 | 575  | breakfast         |

  Scenario: More with the ordered lunch
    When I add 1 Egg to the lunch on "2026-12-15"
    And 4 dishes are looked up
    Then the food days from "2026-12-15" through "2026-12-15" are:
      | day        | meals                        | kcal | missing           |
      | 2026-12-15 | lunch: Pea soup 150 + Egg 80 | 230  | breakfast, dinner |

  Scenario: A menu for the whole day leaves no meal missing
    Given Teletál confirmed the order 1002:
      | week     | day    | code | dish     | price | portions |
      | 2026-W51 | Monday | Z10  | Full Day | 4000  | 1        |
    Then the food days from "2026-12-14" through "2026-12-14" are:
      | day        | meals             | kcal | missing |
      | 2026-12-14 | lunch: Full Day ? | 0    |         |

  Scenario: A food corrected later does not change what was eaten
    When I say that snack on "2026-12-16" was 2 Egg
    And the food "Egg" is corrected to 90 kcal
    And I say that snack on "2026-12-15" was 2 Egg
    And I take back what I said of the lunch on "2026-12-16"
    And I say that nothing was eaten for lunch on "2026-12-16"
    And I say that nothing was eaten for lunch on "2026-12-15"
    Then the food days from "2026-12-15" through "2026-12-16" are:
      | day        | meals                          | kcal | missing           |
      | 2026-12-15 | lunch: nothing; snack: Egg 180 | 180  | breakfast, dinner |
      | 2026-12-16 | lunch: nothing; snack: Egg 160 | 160  | breakfast, dinner |

  Scenario Outline: What can't be is refused
    When I say that <told>
    Then it is refused: <why>

    Examples:
      | told                                                   | why                |
      | breakfast on "2026-12-17" was 2 Egg                    | day                |
      | breakfast on "2026-12-16" was 0 Egg                    | amount             |
      | breakfast on "2026-12-16" was "Toast" with 100000 kcal | kcal               |
      | breakfast on "2026-12-16" was a food nobody knows      | no such food       |
      | breakfast on "2026-12-16" was the usual "Feast"        | no such usual meal |
      | dinner on "2026-12-16" was 1 of the dish A9            | not ordered        |
