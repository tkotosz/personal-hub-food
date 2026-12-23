Feature: Set a goal
  In order to lose or gain weight slowly
  As the owner
  I want to say how many calories more or fewer than I burn I want to eat a day

  Rules:
    - Until one is set the goal is 0: as many as are burned.
    - A goal is for today and the days after it. The days before keep the one they had.
    - It is at most 500 calories either way.

  Scenario: A goal counts from the day it is set
    When I set the goal to -300 calories
    Then the goals from "2026-12-15" through "2026-12-17" are "0, -300, -300"

  Scenario: Another one later leaves the days before alone
    Given I set the goal to -300 calories
    When 2 days later I set the goal to 200 calories
    Then the goals from "2026-12-15" through "2026-12-19" are "0, -300, -300, 200, 200"

  Scenario: Changed on the same day, the last one counts
    Given I set the goal to -300 calories
    When I set the goal to -100 calories
    Then the goals from "2026-12-15" through "2026-12-16" are "0, -100"

  Scenario Outline: Too much is refused
    When I set the goal to <calories> calories
    Then the goal is refused
    And the goals from "2026-12-16" through "2026-12-16" are "0"

    Examples:
      | calories |
      | -501     |
      | 501      |

  Scenario: The most is fine
    When I set the goal to -500 calories
    Then the goals from "2026-12-16" through "2026-12-16" are "-500"
