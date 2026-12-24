Feature: Find a lunch
  In order to know what I had, and whether I liked it enough to have it again
  As the owner
  I want every lunch I ever ordered in one list, and to find one by its name

  Rules:
    - Every dish of every day is one of them, the newest day first, those to come too.
    - A lunch is found by its name and by its courses', small letters and accents aside.

  # The day is Wednesday, 2026-12-16: week 51
  Background:
    Given Teletál has these dishes:
      | week     | day     | code | courses                            |
      | 2021-W38 | Monday  | A1   | Bean soup 200                      |
      | 2026-W51 | Tuesday | Z10  | Túró dumpling 400, Beef stew 700   |
      | 2026-W52 | Monday  | Z10  | Porridge 300, Bean soup 210        |
    And Teletál confirmed the order 1001:
      | week     | day     | code | dish      | price | portions |
      | 2021-W38 | Monday  | A1   | Bean soup | 900   | 1        |
      | 2026-W51 | Tuesday | Z10  | Full day  | 4000  | 1        |
      | 2026-W51 | Tuesday | C3   | Rice cake | 700   | 2        |
      | 2026-W52 | Monday  | Z10  | Full day  | 4000  | 1        |
      | 2026-W52 | Friday  | A1   | Pea soup  | 950   | 1        |
    And Teletál confirmed the order 1002:
      | week     | day    | code | dish     | price | portions |
      | 2026-W52 | Friday | A1   | Pea soup | 950   | -1       |
    And 4 dishes are looked up

  Scenario: All of them
    Then the lunches with "" are:
      | day        | dish      |
      | 2026-12-21 | Full day  |
      | 2026-12-15 | Full day  |
      | 2026-12-15 | Rice cake |
      | 2021-09-20 | Bean soup |

  Scenario: By a name, or a course's
    Then the lunches with "bean SOUP" are:
      | day        | dish      |
      | 2026-12-21 | Full day  |
      | 2021-09-20 | Bean soup |
    And the lunches with "turo full" are:
      | day        | dish     |
      | 2026-12-15 | Full day |
    And there is no lunch with "pea"

  Scenario: Some of them at a time
    Then 2 of the 4 lunches after the first are "Full day, Rice cake"
    And 5 of the 4 lunches after the first 3 are "Bean soup"
