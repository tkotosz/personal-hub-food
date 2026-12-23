<?php

declare(strict_types=1);

namespace App\Infrastructure\Postgres;

use PDO;
use PDOException;
use RuntimeException;

/** Rows read from the database, and the values in them. */
final readonly class Rows
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @param array<string, ?string> $values
     * @return list<array<array-key, mixed>>
     * @throws RuntimeException the database is down
     */
    public function read(string $sql, array $values): array
    {
        try {
            $statement = $this->pdo->prepare($sql);
            $statement->execute($values);

            return array_values(array_filter($statement->fetchAll(PDO::FETCH_ASSOC), is_array(...)));
        } catch (PDOException $exception) {
            throw new RuntimeException('The database could not be read: ' . $exception->getMessage(), 0, $exception);
        }
    }

    public static function int(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    public static function float(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }
}
