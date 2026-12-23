Feature: Look up the dishes ordered
  In order to see the calories of what I ordered, also years later
  As the schedule
  I want the details of each ordered dish asked of Teletál once and kept for good

  Rules:
    - One dish at a time, the newest week first.
    - When Teletál does not answer, the dish is asked for again 15 minutes later; one of a week over, the next day.
    - A dish Teletál has no page for is asked for again each day until its week is over.
    - When a menu changes, the ordered dishes of its week are looked up again. What was known stays until there is
      something better.

  # The day is Wednesday, 2026-12-16: week 51
  Background:
    Given Teletál has these dishes:
      | week     | day    | code | courses       |
      | 2026-W51 | Friday | A1   | Pea soup 150  |
      | 2026-W52 | Monday | A1   | Bean soup 200 |
    And Teletál confirmed the order 1001:
      | week     | day    | code | dish      | price | portions |
      | 2026-W51 | Friday | A1   | Pea soup  | 950   | 1        |
      | 2026-W52 | Monday | A1   | Bean soup | 900   | 1        |

  Scenario: Each is asked for once
    When 3 dishes are looked up
    Then Teletál was asked for "2026-W52 1:A1, 2026-W51 5:A1"
    And nothing is left to look up

  Scenario: Teletál is down for a while
    Given Teletál is down
    When 2 dishes are looked up
    Then nothing is left to look up
    Given Teletál is up again
    And 15 minutes passed
    When 2 dishes are looked up
    Then the calories of "2026-12-21" are 200

  Scenario: Teletál has no page for it yet
    Given Teletál has no dish "2026-W52 1:A1"
    When 2 dishes are looked up
    And 23 hours passed
    Then nothing is left to look up
    When 1 hour passed
    And Teletál has these dishes:
      | week     | day    | code | courses       |
      | 2026-W52 | Monday | A1   | Bean soup 210 |
    And 1 dish is looked up
    Then the calories of "2026-12-21" are 210
    And nothing is left to look up

  Scenario: A week over is not asked for again
    Given 14 days passed
    And Teletál has no dish "2026-W52 1:A1"
    When 2 dishes are looked up
    And 2 days passed
    Then nothing is left to look up

  Scenario: The menu changed after the order
    Given 2 dishes were looked up
    And Teletál has these dishes:
      | week     | day    | code | courses       |
      | 2026-W52 | Monday | A1   | Leek soup 250 |
    And Teletál has published the menu of "2026-W52" with "Leek soup"
    When Teletál's menus are fetched
    Then the calories of "2026-12-21" are 200
    When 1 dish is looked up
    Then the calories of "2026-12-21" are 250

  Scenario: A page that is gone takes nothing away
    Given 2 dishes were looked up
    And Teletál has no dish "2026-W52 1:A1"
    And Teletál has published the menu of "2026-W52" with "Leek soup"
    When Teletál's menus are fetched
    And 1 dish is looked up
    Then the calories of "2026-12-21" are 200
