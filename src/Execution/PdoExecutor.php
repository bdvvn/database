<?php

declare(strict_types=1);

namespace Bdvvn\Database\Execution;

final readonly class PdoExecutor implements Executor
{
    public function __construct(
        private \PDO $pdo,
    ) {
    }

    public function fetchOne(string $sql, array $bindings): ?array
    {
        $row = $this->run($sql, $bindings)->fetch(\PDO::FETCH_ASSOC);

        return is_array($row) ? self::narrowAssoc($row) : null;
    }

    public function fetchAll(string $sql, array $bindings): array
    {
        $rows = $this->run($sql, $bindings)->fetchAll(\PDO::FETCH_ASSOC);
        $result = [];

        foreach ($rows as $row) {
            if (is_array($row)) {
                $result[] = self::narrowAssoc($row);
            }
        }

        return $result;
    }

    public function fetchValue(string $sql, array $bindings): mixed
    {
        return $this->run($sql, $bindings)->fetchColumn();
    }

    public function execute(string $sql, array $bindings): int
    {
        return $this->run($sql, $bindings)->rowCount();
    }

    public function lastInsertId(?string $sequence = null): ?string
    {
        $id = $sequence === null ? $this->pdo->lastInsertId() : $this->pdo->lastInsertId($sequence);

        return $id === false || $id === '' ? null : $id;
    }

    /**
     * @param list<mixed> $bindings
     */
    private function run(string $sql, array $bindings): \PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        if (!$stmt instanceof \PDOStatement) {
            throw new \RuntimeException('Impossible de préparer la requête SQL.');
        }

        foreach ($bindings as $index => $value) {
            $stmt->bindValue($index + 1, $value, self::paramType($value));
        }

        if (!$stmt->execute()) {
            throw new \RuntimeException('Impossible d’exécuter la requête SQL.');
        }

        return $stmt;
    }

    private static function paramType(mixed $value): int
    {
        return match (true) {
            $value === null => \PDO::PARAM_NULL,
            is_bool($value) => \PDO::PARAM_BOOL,
            is_int($value)  => \PDO::PARAM_INT,
            default         => \PDO::PARAM_STR,
        };
    }

    /**
     * @param array<array-key, mixed> $row
     *
     * @return array<string, mixed>
     */
    private static function narrowAssoc(array $row): array
    {
        $result = [];
        foreach ($row as $key => $value) {
            $result[(string) $key] = $value;
        }

        return $result;
    }
}
