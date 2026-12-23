-- The owner's own table of foods: the values are for 100 grams, a piece or a portion (`unit`). Null is unknown.
CREATE TABLE foods (
    id TEXT PRIMARY KEY,
    name TEXT NOT NULL,
    other_names JSONB NOT NULL,
    unit TEXT NOT NULL CHECK (unit IN ('gram', 'piece', 'portion')),
    kcal DOUBLE PRECISION NOT NULL,
    protein DOUBLE PRECISION,
    carbohydrate DOUBLE PRECISION,
    fat DOUBLE PRECISION,
    source TEXT NOT NULL
);

-- Foods often eaten together, each with its amount: [{"foodId", "amount"}].
CREATE TABLE usual_meals (
    id TEXT PRIMARY KEY,
    name TEXT NOT NULL,
    foods JSONB NOT NULL
);

-- The meals the owner told, each at most once a day. A line keeps the values it was entered with; one of a dish that was
-- ordered (`dishDay`, `dishCode`) has none, they are the dish's. No lines: nothing was eaten. A lunch that was ordered
-- and that nobody changed is not here.
CREATE TABLE meals (
    day DATE NOT NULL,
    kind TEXT NOT NULL CHECK (kind IN ('breakfast', 'lunch', 'dinner', 'snack')),
    lines JSONB NOT NULL,
    PRIMARY KEY (day, kind)
);
