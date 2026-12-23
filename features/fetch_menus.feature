Feature: Fetch Teletál's menus
  In order to plan my lunches without downloading anything
  As the schedule
  I want the menu of this week and the next four kept, and told when a new week's is out

  Rules:
    - Read are this week's menu and those of the next four weeks. A week not published yet is no problem.
    - A new week is told once, and nothing at the first fetch. A changed menu replaces the last one without a word.
    - When a menu can't be read, the last good one stays. A problem that lasts a day is told to the owner, once.
    - A week over is dropped, with its menu and details. A week is over when it is Monday in Budapest.
    - The menus are looked at once a day, after a problem once an hour, and when the owner asks.
    - A changed menu drops the details of its dishes: a code may be another dish now.

  # The day is Wednesday, 2026-12-16: week 51
  Background:
    Given Teletál has published the menu of "2026-W51" with "Bean soup"
    And Teletál has published the menu of "2026-W52" with "Corn soup"

  Scenario: The first fetch fills the menus and tells nothing
    When Teletál's menus are fetched
    Then the menus are "2026-W51: Bean soup, 2026-W52: Corn soup"
    And no new menu is told

  Scenario: Five weeks are read
    Given Teletál has published the menu of "2026-W50" with "Old soup"
    And Teletál has published the menu of "2027-W02" with "Leek soup"
    And Teletál has published the menu of "2027-W03" with "Far soup"
    When Teletál's menus are fetched
    Then the menus are "2026-W51: Bean soup, 2026-W52: Corn soup, 2027-W02: Leek soup"

  Scenario: A new week is told once
    Given Teletál's menus were fetched
    And Teletál has published the menu of "2026-W53" with "Pea soup"
    When Teletál's menus are fetched
    Then the menu of "2026-W53" is told
    When Teletál's menus are fetched the next day
    Then no new menu is told

  Scenario: A changed menu
    Given Teletál's menus were fetched
    And Teletál has published the menu of "2026-W52" with "Tomato soup"
    When Teletál's menus are fetched
    Then the menus are "2026-W51: Bean soup, 2026-W52: Tomato soup"
    And no new menu is told

  Scenario: Teletál is down
    Given Teletál's menus were fetched
    And Teletál is down
    When Teletál's menus are fetched
    Then the menus are "2026-W51: Bean soup, 2026-W52: Corn soup"
    And reading the menus has the problem "Teletál did not answer"

  Scenario: A week is over
    Given Teletál's menus were fetched
    And 5 days passed
    Then the menus are "2026-W52: Corn soup"
    When Teletál's menus are fetched
    Then the menus are "2026-W52: Corn soup"

  Scenario: Teletál is down for a day
    Given Teletál's menus were fetched
    And Teletál is down
    When Teletál's menus are fetched
    And Teletál's menus are fetched the next day
    And Teletál's menus are fetched the next day
    Then the owner is told "Teletál's menus can't be read"
    And the owner was told once

  Scenario Outline: When a fetch is due
    Given <before>
    And Teletál's menus were fetched
    When <time> passed
    Then a fetch <is> due

    Examples:
      | before                                               | time       | is     |
      | Teletál has published the menu of "2026-W53" with "" | 23 hours   | is not |
      | Teletál has published the menu of "2026-W53" with "" | 24 hours   | is     |
      | Teletál is down                                      | 59 minutes | is not |
      | Teletál is down                                      | 60 minutes | is     |

  Scenario: The owner asks for a fetch
    Given Teletál's menus were fetched
    When the owner asks for the menus
    Then a fetch is due
    When Teletál's menus are fetched
    Then a fetch is not due
