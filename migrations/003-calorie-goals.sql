-- How many calories more (below zero: fewer) than they burn the owner wants to eat a day, each from its day on until the
-- next one's. Before the first it is 0.
CREATE TABLE calorie_goals (
    from_day DATE PRIMARY KEY,
    calories INTEGER NOT NULL
);
