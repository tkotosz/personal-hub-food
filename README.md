# food

A [personal-hub](https://github.com/tkotosz/personal-hub) service: what the owner eats. It keeps the
lunches ordered from Teletál (teletal.hu), a Hungarian meal delivery, with everything known of them:
courses, calories, nutrition, ingredients, allergens. It keeps the other meals the owner tells, with a
table of the owner's own foods. It also keeps Teletál's weekly menus, for the lunch planner in the admin app.

It is built with the [Turnout](https://turnout.readthedocs.io/) framework and meets the platform's
service contract (personal-hub `docs/architecture.md`, section 7).

- **Admin GraphQL** at `/graphql/admin`: a Federation v2 subgraph (`schema/admin.graphql`): Teletál's
  menus and dishes, the ordered days, every lunch by its name (`foodLunches`), recording an order, the
  meals of each day, the table of foods.
- **Tools** at `/mcp-tools/admin.graphql`: `food_ordered_days`, `food_record_order`, `food_fetch_menus`,
  `food_days`, `food_today`, `food_table`, `food_save_meal`.
- **Events** as CloudEvents: `food.menu.published` when a week's menu is out (`week`, `dishes`, `url`),
  `food.order.recorded` for a new order (`orderId`, `weeks`, `price`), and `food.notification.requested`
  when the owner has to look at something. The service consumes none.
- `GET /health`, `GET /metrics` (Prometheus text, `food_…`).
- **Logs** as JSON lines, **traces** through OpenTelemetry, **failed runs** kept to replay (below).
  A log line never quotes an order.

## Orders

An order comes from the mail in which Teletál confirms it. The service reads no mail: a rule in the
hub's automations app gives it the mail's text (`recordFoodOrder`, the tool `food_record_order`).

- An order is known by its number and kept once. A change or a cancellation is an order of its own,
  with negative quantities. A day is the sum of all the orders for it.
- All of the text is understood or nothing is kept: a line of another kind, a sum or a total that is
  not right. Then the answer is the user error `UNREADABLE`, and the owner gets a notification.
- Kept are the number, the dishes, prices and quantities. The name and address in the mail are not.
- A menu ordered for the whole week has one line and one price. It comes on the weekdays Teletál has a
  dish for under its code, and each of them shows an equal share of the price.

The worker looks up each ordered dish at Teletál, one request in 15 seconds at most, the newest week
first, and keeps what it finds for good. When a week's menu changes, its ordered dishes are looked up
again. Until a week is over, a dish Teletál has no page for is asked for once a day.

What is not known is null, never zero or none.

## Meals and foods

A day has a breakfast, a lunch, a dinner and snacks, each at most once (`foodDays`, `saveFoodMeal`).

- **An ordered lunch counts only once the owner says that they ate it**, never by itself: a day whose lunch
  nobody told of has it `missing`. Telling a meal replaces it (no lines: nothing was eaten), `add: true` adds to
  what was told, and `removeFoodMeal` takes it back.
- **`waiting`** has the dishes of the day and the two before it that are not eaten yet, with the portions left: some
  of Friday's are for the weekend. A dish can be eaten on another day than it came (`dishDay`), and as another meal
  than lunch. `foodLunchToTell` is today's lunch while nothing was told of it, for
  a reminder; `foodToday` has every meal still `missing` today.
- **The table of foods** is the owner's own and starts empty. A food's values are for 100 grams, a piece or a
  portion; `source` says where they come from. The service looks nothing up. A name belongs to one food.
- **A usual meal** is a name for foods often eaten together. On a meal it is one line, so many portions of it, with
  the values its foods have then (`usualMealId`).
- **A meal keeps the values it was told with.** Correcting a food changes later meals only. A dish of
  Teletál's is the exception: its values are Teletál's, and come when it is looked up.
- **`missing`** has the meals nobody told of yet. A menu for the whole day (`DishKey::WHOLE_DAY`) leaves
  none missing: Teletál does not say which of its courses is which meal.
- **The goal** (`saveFoodGoal`, each day's `goal`) is how many calories a day more than they burn the owner
  wants to eat, below zero to lose weight: 0 until it is set, 500 either way at most. A day keeps the goal it
  had. What is burned is not known here: who shows both adds the goal to it.

## Teletál's menus

Teletál publishes each week's menu as a spreadsheet; it says what a dish is called and what it costs.
Photos, calories, ingredients and allergens stand only on Teletál's page for one dish.

- **Menus:** this week's and the next four, looked at once a day (after a problem once an hour), one
  request a week. Teletál does not send a file again while its version (the ETag) is the known one. A
  week not published yet is no problem. A file that can't be read is one: the week's last good menu
  stays, and the other weeks are read. A problem that lasts a day is told to the owner, once.
  `fetchFoodMenus` asks for a look within seconds.
- **A new week** is told as `food.menu.published`; the first fetch and a changed menu are not.
- **Details:** asked of Teletál when somebody looks at a dish (`foodTeletalDetails`) or ordered it, because
  one page takes Teletál 2 to 10 seconds. One dish at a time, whoever asks (a lock in PostgreSQL). Those
  of the planner are kept until the week is over or its menu changes.
- **Allergens** are null when they are not known for sure: a list is missing, or has a name nobody knows.
  They come from the lists and from the ingredients in bold; the words are in `AllergenWords`.

A weekend line has a price but no name (`named: false`). A week over (Monday in Budapest) is dropped.

## Working on it

```sh
make test      # Behat and PHPUnit, with a PostgreSQL of their own
make lint      # PHPStan (level max, the layers) and PHPCS
```

They need only Docker. To run a checkout on a local personal-hub: `make dev service=food` there; its
`make contract-verify` checks the service with the others.

This repository is public. Tests and examples use invented orders, names and dishes: the owner's orders
are personal, and Teletál's dishes, prices and photos are theirs.

## The image

`tkotosz/personal-hub-food:X.Y.Z`, published by the release `vX.Y.Z`. HTTP on port 8080:
`/graphql/admin`, `/mcp-tools/admin.graphql`, `/health`, `/metrics`.

| Setting | What it is |
|---|---|
| `DATABASE_URL` | PostgreSQL, `postgresql://user:password@host:5432/database` |
| `MESSAGE_BROKER_URL` | RabbitMQ with the events exchange, `amqp://user:password@host:5672/%2f` (the worker) |
| `LOG_LEVEL` | The lowest level written: `debug`, `info` (default), `notice`, `warning`, `error` |
| `OTEL_*` | OpenTelemetry's own settings; off without `OTEL_PHP_AUTOLOAD_ENABLED=true` |

| Command | When |
|---|---|
| (the image's own) | The HTTP server |
| `vendor/bin/turnout db:migrate` | Once before each new version starts |
| `vendor/bin/turnout worker:run` | Always running, one only: sends the events, fetches the menus, looks up dishes |

It writes to `/tmp` and to `/app/var/traces` ("Failed runs"), the volume `food-traces` on the hub. It
reaches www.teletal.hu.

## Failed runs

A run where a step threw (a request, a command, a use case run from a resolver or the worker) is kept as a file in `var/traces/`, on the volume `food-traces` (it lasts across versions). Only the failed runs,
without values (requests and data may be personal): what ran, on which rail, how long, and what
threw where. At most 200 a pipeline, the oldest removed first. The tests keep none.

The log line of a step that threw names its run (`runId` beside `traceId`);
so does its span in the monitoring (`turnout.run_id`). The run's file is
`var/traces/<pipeline>/<runId>.json`, its pipeline's document in `var/traces/_pipelines/`.

To replay one, copy the pipeline's folder and `_pipelines/` from where it runs (personal-hub's
`bin/run-fetch food <run id>` does, and prints the folder), then, here, on the host:

```sh
vendor/bin/turnout view --traces <that folder>   # on boards, in the browser
vendor/bin/turnout run <run id> --traces <that folder>   # as text
```

In a running container: `vendor/bin/turnout runs --failed`.

## Layout and tests

`src/Domain/`, `src/Application/<UseCase>/`, `src/Infrastructure/` (PostgreSQL, Teletál's website and
mails, in memory), and the ways in: `src/Presentation/Http/` and `src/Presentation/Cli/` (`db:migrate`,
`worker:run`). Five kinds of tests: `features/` (Behat), `tests/Unit/`, `tests/Ports/`,
`tests/Contract/` (in memory and PostgreSQL), `tests/EndToEnd/`; the layers and the conventions in
`tests/Architecture/`. More in `AGENTS.md`.

## Dependency updates on GitHub

After the first push to `main`, let CI run. Check the job names in `.github/ci-ruleset.json`
against the results. From the new repository, run `bash .github/setup-dependabot.sh` with
`jq` and the GitHub CLI signed in as a repository administrator. This creates the default
branch ruleset if needed and verifies required checks, Dependabot alerts, automatic security
updates and auto-merge. If existing rules are missing checks, update them and run it again.

Dependabot checks Composer daily and GitHub Actions monthly. Security fixes are grouped
separately. The weekly Composer audit can flag advisories before GitHub offers a fix.
Dependabot pull requests merge when required checks pass. A failed CI run mentions the
repository owner on the pull request.
