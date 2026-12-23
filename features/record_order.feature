Feature: Keep an order from Teletál
  In order to know what I ordered without writing it down
  As the owner
  I want each order kept from the mail in which Teletál confirms it

  Rules:
    - An order is known by its number, and kept once.
    - All of the mail is understood or nothing is kept; then the owner is told.
    - A change or a cancellation is an order of its own.

  # The day is Wednesday, 2026-12-16: week 51
  Scenario: An order is kept once
    When Teletál confirms the order 1001:
      | week     | day       | code | dish       | price | portions |
      | 2026-W52 | Monday    | A1   | Bean soup  | 900   | 1        |
      | 2026-W52 | Wednesday | B2   | Fried fish | 2100  | 1        |
    Then the order is new
    When Teletál confirms the order 1001:
      | week     | day    | code | dish      | price | portions |
      | 2026-W52 | Monday | A1   | Bean soup | 900   | 1        |
    Then the order was kept before
    And the ordered days are:
      | day        | dishes     | price |
      | 2026-12-21 | Bean soup  | 900   |
      | 2026-12-23 | Fried fish | 2100  |

  Scenario: A mail that can't be read in full
    When Teletál sends a mail that says "Your order: soup, I think"
    Then the order is not kept, because "It has no order number"
    And the owner is told "A Teletál order can't be read"
    When Teletál sends a mail that says "Your order: soup, I think"
    Then the owner was told once
