<?php

declare(strict_types=1);

use App\Domain\CalorieGoals;
use App\Domain\Confirmations;
use App\Domain\Foods;
use App\Domain\Meals;
use App\Domain\Notices;
use App\Domain\Orders;
use App\Domain\Teletal;
use App\Domain\TeletalStore;
use App\Infrastructure\Events\CorrelationIdExtension;
use App\Infrastructure\Postgres\Connection;
use App\Infrastructure\Postgres\PostgresCalorieGoals;
use App\Infrastructure\Postgres\PostgresFoods;
use App\Infrastructure\Postgres\PostgresMeals;
use App\Infrastructure\Postgres\PostgresNotices;
use App\Infrastructure\Postgres\PostgresOrders;
use App\Infrastructure\Postgres\PostgresTeletalStore;
use App\Infrastructure\Teletal\AllergenWords;
use App\Infrastructure\Teletal\ConfirmationText;
use App\Infrastructure\Teletal\DishPage;
use App\Infrastructure\Teletal\HttpTeletal;
use App\Infrastructure\Teletal\MenuSheet;
use App\Presentation\Cli\Cli;
use App\Presentation\Http\Api;
use App\Presentation\Http\Middleware;
use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\LogRecord;
use OpenTelemetry\API\Globals;
use PersonalHub\Sdk\Actor\Actor;
use PersonalHub\Sdk\Actor\ActorExtension;
use PersonalHub\Sdk\Correlation\CorrelationId;
use PersonalHub\Sdk\Logging\LogContext;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\HttpClient;
use Tkotosz\CloudEventsOutbox\Amqp\AmqpUrl;
use Tkotosz\CloudEventsOutbox\EventRecorder;
use Tkotosz\CloudEventsOutbox\Pdo\PdoOutbox;
use Tkotosz\CloudEventsOutbox\SystemClock;
use Tkotosz\CloudEventsOutbox\TraceContext;
use Tkotosz\Container\Container;
use Turnout\Application;
use Turnout\Console\Commands;
use Turnout\Environment;
use Turnout\Http\Middlewares;
use Turnout\OpenTelemetry\Spans;
use Turnout\Pipeline\Observer;
use Turnout\Trace\Keep;
use Turnout\Trace\Traces;

// What autowiring can't handle: every other class is created from its constructor. The settings
// come from environment variables (README, "The image").

// a setting the service cannot run without
$required = static fn (Container $c, string $name): string => $c->get(Environment::class)->variable($name)
    ?? throw new LogicException("$name is not set (README, \"The image\")");

return [
    // the service over HTTP, the middleware every request goes through first, its console commands
    Application::class => Api::class,
    Middlewares::class => Middleware::class,
    Commands::class => Cli::class,

    // its database and the message broker (the broker only for the worker)
    PDO::class => static fn (Container $c): PDO => Connection::fromUrl($required($c, 'DATABASE_URL')),
    AMQPChannel::class => static fn (Container $c): AMQPChannel => AmqpUrl::channel(
        $required($c, 'MESSAGE_BROKER_URL'),
    ),

    // Teletál's menus, the orders and the dishes ordered, the foods, the meals and the goals, kept in PostgreSQL;
    // the owner told of a problem through the notifier (an event in the outbox)
    TeletalStore::class => PostgresTeletalStore::class,
    Orders::class => PostgresOrders::class,
    Foods::class => PostgresFoods::class,
    Meals::class => PostgresMeals::class,
    CalorieGoals::class => PostgresCalorieGoals::class,
    Notices::class => PostgresNotices::class,

    // Teletál's website (public, no connection), and the mail in which it confirms an order
    Teletal::class => static fn (): Teletal => new HttpTeletal(
        HttpClient::create(),
        new MenuSheet(),
        new DishPage(new AllergenWords()),
    ),
    Confirmations::class => ConfirmationText::class,
    ClockInterface::class => SystemClock::class,

    // events: recorded in the outbox table in the change's transaction, with the trace and the
    // request's correlation id (the service consumes no events)
    EventRecorder::class => static fn (Container $c): EventRecorder => new EventRecorder(
        new PdoOutbox($c->get(PDO::class)),
        'food',
        [new TraceContext(), $c->get(CorrelationIdExtension::class), $c->get(ActorExtension::class)],
    ),
    // who does what is being done (personal-hub contract/events.md): the request's client, or
    // `system` outside a request
    Actor::class => static fn (): Actor => new Actor(),

    // log lines: JSON on the error output, with service, level, correlationId and traceId
    // (personal-hub contract); LOG_LEVEL sets the lowest level written (info by default). The
    // kernel logs a step that threw with this logger (Turnout's LogFailures): its run's id
    // (`runId`, the name of the run's file in var/traces) is copied beside traceId, under "extra"
    CorrelationId::class => static fn (): CorrelationId => new CorrelationId(),
    LoggerInterface::class => static fn (Container $c): LoggerInterface => new Logger(
        'food',
        [new StreamHandler('php://stderr', match ($c->get(Environment::class)->variable('LOG_LEVEL')) {
            'debug' => Level::Debug,
            'notice' => Level::Notice,
            'warning' => Level::Warning,
            'error' => Level::Error,
            default => Level::Info,
        })->setFormatter(new JsonFormatter())],
        [
            new LogContext($c->get(CorrelationId::class), 'food'),
            static fn (LogRecord $record): LogRecord => is_string($record->context['runId'] ?? null)
                ? $record->with(extra: [...$record->extra, 'runId' => $record->context['runId']])
                : $record,
        ],
    ),

    // the runs where something broke (a step threw), kept to replay (README "Failed runs"):
    // without values (they may hold personal data), at most 200 a pipeline, the oldest removed
    // first, in var/traces (a volume on the hub). The tests keep none (TestContainer).
    Traces::class => static fn (): Traces => new Traces(
        dirname(__DIR__) . '/var/traces',
        Keep::Failures,
        values: false,
        most: 200,
        root: dirname(__DIR__),
    ),

    // a span for every run and each of its stages (tkotosz/turnout-opentelemetry), from the
    // tracer provider OpenTelemetry's autoloading set up (the OTEL_* settings): a run's span
    // is a child of the span current when it starts (the request's, an event's consumer span)
    Observer::class => static fn (): Observer => new Spans(Globals::tracerProvider()->getTracer('turnout')),
];
