<?php

declare(strict_types=1);

namespace Bdvvn\Database\Tests\Integration;

use Bdvvn\Database\Connection;
use Bdvvn\Env\Env;
use Bdvvn\Env\InvalidVariableException;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class ConnectionFromEnvTest extends TestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $backup;

    protected function setUp(): void
    {
        $this->backup = $_ENV;
    }

    protected function tearDown(): void
    {
        $_ENV = $this->backup;
    }

    public function test_from_env_builds_sqlite_connection(): void
    {
        $_ENV['DB_DRIVER'] = 'sqlite';
        $_ENV['DB_DATABASE'] = ':memory:';

        $db = Connection::fromEnv(new Env());

        self::assertSame('sqlite', $db->pdo()->getAttribute(\PDO::ATTR_DRIVER_NAME));
    }

    public function test_from_env_reads_through_injected_env_instance(): void
    {
        // Aucune variable dans $_ENV : les valeurs viennent uniquement de l'instance Env.
        unset($_ENV['DB_DRIVER'], $_ENV['DB_DATABASE']);

        $env = (new Env())->apply([
            'DB_DRIVER'   => 'sqlite',
            'DB_DATABASE' => ':memory:',
        ], override: true);

        try {
            $db = Connection::fromEnv($env);
            self::assertSame('sqlite', $db->pdo()->getAttribute(\PDO::ATTR_DRIVER_NAME));
        } finally {
            $env->reset();
        }
    }

    public function test_from_env_rejects_unsupported_driver(): void
    {
        $_ENV['DB_DRIVER'] = 'oracle';

        $this->expectException(\InvalidArgumentException::class);

        Connection::fromEnv(new Env());
    }

    public function test_from_env_rejects_invalid_port_before_connecting(): void
    {
        $_ENV['DB_DRIVER'] = 'mysql';
        $_ENV['DB_PORT'] = 'abc';
        $_ENV['DB_NAME'] = 'app';

        $this->expectException(InvalidVariableException::class);

        Connection::fromEnv(new Env());
    }

    public function test_from_env_rejects_out_of_range_port_before_connecting(): void
    {
        $_ENV['DB_DRIVER'] = 'mysql';
        $_ENV['DB_PORT'] = '70000';
        $_ENV['DB_NAME'] = 'app';

        $this->expectException(\InvalidArgumentException::class);

        Connection::fromEnv(new Env());
    }

    public function test_mysql_rejects_dsn_injection_in_dbname(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        // Tentative d'injection d'un attribut DSN supplémentaire via le nom de base.
        Connection::mysql('127.0.0.1', 3306, 'app;charset=latin1', 'user', 'secret');
    }

    public function test_mysql_rejects_dsn_injection_in_host(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Connection::mysql("127.0.0.1;dbname=evil", 3306, 'app', 'user', 'secret');
    }

    public function test_constructor_forces_exception_error_mode_on_injected_pdo(): void
    {
        // Un PDO injecté en mode silencieux masquerait les erreurs SQL (prepare/execute
        // renverraient false, fetch* rendraient null/0). Le constructeur doit verrouiller
        // ERRMODE_EXCEPTION pour préserver l'invariant de remontée d'erreurs du module.
        $pdo = new \PDO('sqlite::memory:');
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_SILENT);

        $connection = new Connection($pdo);

        self::assertSame(
            \PDO::ERRMODE_EXCEPTION,
            $connection->pdo()->getAttribute(\PDO::ATTR_ERRMODE),
        );
    }

    public function test_from_env_requires_database_name_for_sqlite_default(): void
    {
        // Driver sqlite sans chemin → ':memory:' par défaut, donc connexion valide.
        $_ENV['DB_DRIVER'] = 'sqlite';
        unset($_ENV['DB_PATH'], $_ENV['DB_DATABASE'], $_ENV['DB_NAME']);

        $db = Connection::fromEnv(new Env());

        self::assertSame('sqlite', $db->pdo()->getAttribute(\PDO::ATTR_DRIVER_NAME));
    }
}
