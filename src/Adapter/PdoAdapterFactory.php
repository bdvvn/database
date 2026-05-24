<?php

declare(strict_types=1);

namespace Bdvvn\Database\Adapter;

final class PdoAdapterFactory
{
    private function __construct()
    {
    }

    public static function fromPdo(\PDO $pdo): SqlAdapter
    {
        $driver = $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
        if (!is_string($driver)) {
            throw new \InvalidArgumentException('Driver PDO invalide.');
        }

        $driver = strtolower($driver);

        return match ($driver) {
            'mysql' => new MySqlAdapter(),
            'pgsql' => new PostgreSqlAdapter(),
            'sqlite' => new SqliteAdapter(),
            default => throw new \InvalidArgumentException('Driver PDO non supporté : ' . substr($driver, 0, 32)),
        };
    }
}
