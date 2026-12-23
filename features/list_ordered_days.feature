Feature: See what is for lunch
  In order to know what comes for lunch, and what is in it
  As the owner
  I want each day with everything I ordered for it

  Rules:
    - A day is the sum of all the orders for it: what is taken back is no longer there.
    - A menu ordered for the whole week comes on the weekdays Teletál has a dish for, on all five when it has none.
      Each of them has an equal share of its price.
    - What is not known is unknown, never zero.

  # The day is Wednesday, 2026-12-16: week 51
  Scenario: A dish is taken back
    Given Teletál confirmed the order 1001:
      | week     | day     | code | dish      | price | portions |
      | 2026-W52 | Monday  | A1   | Bean soup | 900   | 1        |
      | 2026-W52 | Monday  | C3   | Rice cake | 700   | 2        |
      | 2026-W52 | Tuesday | A1   | Pea soup  | 950   | 1        |
    And Teletál confirmed the order 1002:
      | week     | day     | code | dish      | price | portions |
      | 2026-W52 | Monday  | C3   | Rice cake | 700   | -1       |
      | 2026-W52 | Tuesday | A1   | Pea soup  | 950   | -1       |
    Then the ordered days are:
      | day        | dishes               | price |
      | 2026-12-21 | Bean soup, Rice cake | 1600  |

  Scenario: A menu for the whole week
    Given Teletál has these dishes:
      | week     | day       | code | courses                 |
      | 2026-W52 | Monday    | P    | Bean soup 200, Rice 300 |
      | 2026-W52 | Tuesday   | P    | Pea soup 150, Pasta 500 |
      | 2026-W52 | Wednesday | P    | Corn soup 180           |
    And Teletál confirmed the order 1001:
      | week     | day  | code | dish   | price | portions |
      | 2026-W52 | week | P    | Menu 1 | 9000  | 1        |
    Then the ordered days are:
      | day        | dishes | price | kcal |
      | 2026-12-21 | Menu 1 | 1800  |      |
      | 2026-12-22 | Menu 1 | 1800  |      |
      | 2026-12-23 | Menu 1 | 1800  |      |
      | 2026-12-24 | Menu 1 | 1800  |      |
      | 2026-12-25 | Menu 1 | 1800  |      |
    When 5 dishes are looked up
    Then the ordered days are:
      | day        | dishes          | price | kcal |
      | 2026-12-21 | Bean soup, Rice | 3000  | 500  |
      | 2026-12-22 | Pea soup, Pasta | 3000  | 650  |
      | 2026-12-23 | Corn soup       | 3000  | 180  |

  Scenario: One day of a menu for the whole week is taken back
    Given Teletál confirmed the order 1001:
      | week     | day  | code | dish   | price | portions |
      | 2026-W52 | week | P    | Menu 1 | 9000  | 1        |
    And Teletál confirmed the order 1002:
      | week     | day    | code | dish   | price | portions |
      | 2026-W52 | Friday | P    | Menu 1 | 1800  | -1       |
    When 5 dishes are looked up
    Then the ordered days are:
      | day        | dishes | price |
      | 2026-12-21 | Menu 1 | 1800  |
      | 2026-12-22 | Menu 1 | 1800  |
      | 2026-12-23 | Menu 1 | 1800  |
      | 2026-12-24 | Menu 1 | 1800  |

  Scenario: The calories of a day count every portion
    Given Teletál has these dishes:
      | week     | day    | code | courses       |
      | 2026-W52 | Monday | A1   | Bean soup 200 |
      | 2026-W52 | Monday | C3   | Rice cake 350 |
    And Teletál confirmed the order 1001:
      | week     | day     | code | dish      | price | portions |
      | 2026-W52 | Monday  | A1   | Bean soup | 900   | 1        |
      | 2026-W52 | Monday  | C3   | Rice cake | 700   | 2        |
      | 2026-W52 | Tuesday | A9   | Lost soup | 800   | 1        |
    When 3 dishes are looked up
    Then the ordered days are:
      | day        | dishes               | price | kcal |
      | 2026-12-21 | Bean soup, Rice cake | 2300  | 900  |
      | 2026-12-22 | Lost soup            | 800   |      |

  Scenario: Only the days asked for
    Given Teletál confirmed the order 1001:
      | week     | day    | code | dish      | price | portions |
      | 2026-W51 | Friday | A1   | Bean soup | 900   | 1        |
      | 2026-W52 | Monday | A1   | Pea soup  | 950   | 1        |
      | 2026-W53 | Monday | A1   | Corn soup | 950   | 1        |
    Then the days ordered from "2026-12-19" through "2026-12-27" are "2026-12-21"
