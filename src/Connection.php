<?php

declare(strict_types=1);

namespace Bdvvn\Database;

use Bdvvn\Database\Adapter\PdoAdapterFactory;
use Bdvvn\Database\Adapter\SqlAdapter;
use Bdvvn\Database\Execution\Executor;
use Bdvvn\Database\Execution\PdoExecutor;
use Bdvvn\Database\Query\Compiler;
use Bdvvn\Database\Query\IdentifierValidator;

/**
 * Point d'entrée du module : encapsule la connexion PDO, le dialecte et l'exécuteur,
 * et fabrique des {@see QueryBuilder} prêts à l'emploi via {@see Connection::table()}.
 *
 * Les fabriques statiques (mysql/pgsql/sqlite/fromEnv) couvrent les cas usuels ;
 * le constructeur reste utilisable pour brancher un PDO préconfiguré, un dialecte
 * surchargé ou un {@see Executor} décoré (logging, retry, etc.).
 */
final class Connection
{
    private readonly SqlAdapter $adapter;

    private readonly Executor $executor;

    private readonly Compiler $compiler;

    private readonly IdentifierValidator $validator;

    public function __construct(
        private readonly \PDO $pdo,
        ?SqlAdapter $adapter = null,
        ?Executor $executor = null,
        ?Compiler $compiler = null,
        ?IdentifierValidator $validator = null,
    ) {
        $this->adapter = $adapter ?? PdoAdapterFactory::fromPdo($pdo);
        $this->executor = $executor ?? new PdoExecutor($pdo);
        $this->compiler = $compiler ?? new Compiler($this->adapter);
        $this->validator = $validator ?? new IdentifierValidator();
    }

    public function table(string $name): QueryBuilder
    {
        return new QueryBuilder($this->executor, $this->compiler, $this->validator, $name);
    }

    public function pdo(): \PDO
    {
        return $this->pdo;
    }

    public function adapter(): SqlAdapter
    {
        return $this->adapter;
    }

    // ------------------------------------------------------------------
    // Fabriques statiques
    // ------------------------------------------------------------------

    public static function fromEnv(): self
    {
        $driver = strtolower(trim(self::envString('DB_DRIVER', self::envString('DB_CONNECTION', 'mysql'))));

        return match ($driver) {
            'sqlite' => self::sqlite(self::sqlitePath()),
            'pgsql', 'postgres', 'postgresql' => self::postgresql(
                self::envString('DB_HOST', '127.0.0.1'),
                self::port(5432),
                self::databaseName(),
                self::envString('DB_USER'),
                self::envString('DB_PASSWORD'),
            ),
            'mysql', 'mariadb' => self::mysql(
                self::envString('DB_HOST', '127.0.0.1'),
                self::port(3306),
                self::databaseName(),
                self::envString('DB_USER'),
                self::envString('DB_PASSWORD'),
            ),
            default => throw new \InvalidArgumentException('Driver DB non supporté : ' . substr($driver, 0, 32)),
        };
    }

    public static function mysql(
        string $host,
        int $port,
        string $dbname,
        string $user,
        string $password,
    ): self {
        self::assertPort($port);

        $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";

        return new self(new \PDO($dsn, $user, $password, self::baseOptions()));
    }

    public static function mariadb(
        string $host,
        int $port,
        string $dbname,
        string $user,
        string $password,
    ): self {
        return self::mysql($host, $port, $dbname, $user, $password);
    }

    public static function postgresql(
        string $host,
        int $port,
        string $dbname,
        string $user,
        string $password,
    ): self {
        self::assertPort($port);

        $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";

        return new self(new \PDO($dsn, $user, $password, self::baseOptions()));
    }

    public static function pgsql(
        string $host,
        int $port,
        string $dbname,
        string $user,
        string $password,
    ): self {
        return self::postgresql($host, $port, $dbname, $user, $password);
    }

    public static function sqlite(string $path): self
    {
        $pdo = new \PDO('sqlite:' . $path, options: self::sqliteOptions());

        $pdo->exec('PRAGMA foreign_keys = ON');

        $pdo->exec('PRAGMA journal_mode = WAL');

        return new self($pdo);
    }

    /**
     * @return array<int, mixed>
     */
    private static function baseOptions(): array
    {
        return self::sqliteOptions() + [
            \PDO::ATTR_EMULATE_PREPARES => false,
        ];
    }

    /**
     * @return array<int, mixed>
     */
    private static function sqliteOptions(): array
    {
        return [
            \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
        ];
    }

    private static function databaseName(): string
    {
        $name = self::envString('DB_NAME');
        if ($name !== '') {
            return $name;
        }

        $name = self::envString('DB_DATABASE');
        if ($name !== '') {
            return $name;
        }

        throw new \InvalidArgumentException('DB_NAME ou DB_DATABASE doit être défini.');
    }

    private static function sqlitePath(): string
    {
        $path = self::envString('DB_PATH');
        if ($path !== '') {
            return $path;
        }

        $path = self::envString('DB_DATABASE');
        if ($path !== '') {
            return $path;
        }

        return self::envString('DB_NAME', ':memory:');
    }

    private static function port(int $default): int
    {
        $value = self::envGet('DB_PORT');
        if ($value === null || trim($value) === '') {
            return $default;
        }

        $port = filter_var(trim($value), \FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => 1,
                'max_range' => 65_535,
            ],
        ]);

        if (!is_int($port)) {
            throw new \InvalidArgumentException('DB_PORT doit être un entier entre 1 et 65535.');
        }

        return $port;
    }

    private static function assertPort(int $port): void
    {
        if ($port < 1 || $port > 65_535) {
            throw new \InvalidArgumentException('Le port DB doit être compris entre 1 et 65535.');
        }
    }

    private static function envString(string $key, string $default = ''): string
    {
        $value = self::envGet($key);

        return ($value === null || $value === '') ? $default : $value;
    }

    private static function envGet(string $key): ?string
    {
        if (array_key_exists($key, $_ENV) && is_scalar($_ENV[$key])) {
            return (string) $_ENV[$key];
        }

        $value = getenv($key);

        return $value === false ? null : $value;
    }
}
