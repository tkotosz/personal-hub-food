-- The menu of each week (2027-W01) not over yet: its lines, and the version of the file they were read from.
CREATE TABLE teletal_menus (
    week TEXT PRIMARY KEY,
    version TEXT NOT NULL,
    dishes JSONB NOT NULL
);

-- The details of the dishes somebody looked at: asked of Teletál once, kept until the week is over or its menu changes.
CREATE TABLE teletal_details (
    week TEXT NOT NULL,
    day INTEGER NOT NULL,
    code TEXT NOT NULL,
    courses JSONB NOT NULL,
    PRIMARY KEY (week, day, code)
);

-- How reading the menus goes: one row.
CREATE TABLE menu_status (
    one BOOLEAN PRIMARY KEY DEFAULT TRUE CHECK (one),
    last_fetch_at TIMESTAMPTZ,
    last_success_at TIMESTAMPTZ,
    failing_since TIMESTAMPTZ,
    problem TEXT,
    what_to_do TEXT,
    asked BOOLEAN NOT NULL DEFAULT FALSE
);

INSERT INTO menu_status DEFAULT VALUES;

-- The orders, kept for good: each by the number Teletál gave it, so one is kept once.
CREATE TABLE orders (
    id UUID PRIMARY KEY,
    number TEXT NOT NULL UNIQUE,
    ordered_at TIMESTAMPTZ NOT NULL
);

-- What was ordered: a dish of a day (1: Monday), or a menu for the whole week (no day). Prices are forints. A line that
-- takes something back has a negative quantity.
CREATE TABLE order_lines (
    order_id UUID NOT NULL REFERENCES orders (id),
    position INTEGER NOT NULL,
    week TEXT NOT NULL,
    day INTEGER CHECK (day BETWEEN 1 AND 7),
    code TEXT NOT NULL,
    name TEXT NOT NULL,
    unit_price INTEGER NOT NULL,
    quantity INTEGER NOT NULL CHECK (quantity <> 0),
    PRIMARY KEY (order_id, position)
);

CREATE INDEX order_lines_week ON order_lines (week COLLATE "C");

-- The dishes of the orders with their details, kept for good: Teletál may drop its pages. `courses` is null until they
-- are known; `found` says whether Teletál has the dish (null: not looked up yet), `look_up_at` when to look (again).
CREATE TABLE ordered_dishes (
    week TEXT NOT NULL,
    day INTEGER NOT NULL CHECK (day BETWEEN 1 AND 7),
    code TEXT NOT NULL,
    found BOOLEAN,
    courses JSONB,
    look_up_at TIMESTAMPTZ,
    PRIMARY KEY (week, day, code)
);

CREATE INDEX ordered_dishes_look_up ON ordered_dishes (look_up_at) WHERE look_up_at IS NOT NULL;

-- The event outbox (tkotosz/cloudevents-outbox, Pdo\): events waiting to be sent.
CREATE TABLE outbox (
    id VARCHAR(36) PRIMARY KEY,
    type VARCHAR(255) NOT NULL,
    event TEXT NOT NULL,
    recorded_at VARCHAR(32) NOT NULL
);
