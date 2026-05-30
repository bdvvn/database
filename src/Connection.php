<?php

declare(strict_types=1);

namespace Bdvvn\Database;

use Bdvvn\Database\Adapter\PdoAdapterFactory;
use Bdvvn\Database\Adapter\SqlAdapter;
use Bdvvn\Database\Execution\Executor;
use Bdvvn\Database\Execution\PdoExecutor;
use Bdvvn\Database\Query\Compiler;
use Bdvvn\Database\Query\IdentifierValidator;
use Bdvvn\Env\Env;

/**
 * Point d'entrée du module : encapsule la connexion PDO, le dialecte et l'exécuteur,
 * et fabrique des {@see QueryBuilder} prêts à l'emploi via {@see Connection::from()}.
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
        // Invariant de sécurité : tout le module suppose que PDO signale ses erreurs
        // par exception (sinon prepare/execute peuvent renvoyer false silencieusement,
        // et fetch* rendraient null/0 en masquant l'échec). Les fabriques statiques le
        // règlent déjà ; on le verrouille aussi pour un PDO injecté via ce constructeur.
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

        $this->adapter = $adapter ?? PdoAdapterFactory::fromPdo($pdo);
        $this->executor = $executor ?? new PdoExecutor($pdo);
        $this->compiler = $compiler ?? new Compiler($this->adapter);
        $this->validator = $validator ?? new IdentifierValidator();
    }

    /**
     * Démarre une requête sur une table, avec un alias optionnel (ex. from('articles', 'a')).
     *
     * L'alias n'est utilisable qu'en lecture ; UPDATE/DELETE le refusent (cf. {@see QueryBuilder}).
     */
    public function from(string $name, ?string $alias = null): QueryBuilder
    {
        return new QueryBuilder($this->executor, $this->compiler, $this->validator, $name, $alias);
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
    // Transactions
    // ------------------------------------------------------------------

    /**
     * Exécute le callback dans une transaction : COMMIT si tout se passe bien,
     * ROLLBACK automatique si une exception est levée (puis l'exception est relancée).
     *
     * Réentrant : si une transaction est déjà ouverte (PDO ne gère pas
     * l'imbrication native), le callback s'exécute dans la transaction courante et
     * c'est l'appel le plus externe qui décide du COMMIT/ROLLBACK.
     *
     * @template T
     *
     * @param callable(self): T $callback
     *
     * @return T
     */
    public function transaction(callable $callback): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $callback($this);
        }

        $this->pdo->beginTransaction();

        try {
            $result = $callback($this);
            $this->pdo->commit();

            return $result;
        } catch (\Throwable $e) {
            $this->rollBackQuietly();

            throw $e;
        }
    }

    /**
     * ROLLBACK défensif : ne fait rien si le callback a déjà clos la transaction
     * (commit/rollback manuel), évitant un PDOException « no active transaction ».
     */
    private function rollBackQuietly(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    public function rollBack(): bool
    {
        return $this->pdo->rollBack();
    }

    public function inTransaction(): bool
    {
        return $this->pdo->inTransaction();
    }

    // ------------------------------------------------------------------
    // Fabriques statiques
    // ------------------------------------------------------------------

    /**
     * Construit une connexion à partir des variables d'environnement, lues exclusivement
     * via {@see Env}.
     *
     * On peut injecter une instance d'{@see Env} déjà configurée (typiquement après
     * `$env->load('.env')`) ; à défaut une instance lisant l'environnement courant est créée.
     */
    public static function fromEnv(?Env $env = null): self
    {
        $env ??= new Env();

        $driver = strtolower(trim($env->string('DB_DRIVER', $env->string('DB_CONNECTION', 'mysql'))));

        return match ($driver) {
            'sqlite' => self::sqlite(self::sqlitePath($env)),
            'pgsql', 'postgres', 'postgresql' => self::postgresql(
                $env->string('DB_HOST', '127.0.0.1'),
                self::databasePort($env, 5432),
                self::databaseName($env),
                $env->string('DB_USER'),
                $env->string('DB_PASSWORD'),
            ),
            'mysql', 'mariadb' => self::mysql(
                $env->string('DB_HOST', '127.0.0.1'),
                self::databasePort($env, 3306),
                self::databaseName($env),
                $env->string('DB_USER'),
                $env->string('DB_PASSWORD'),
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
        self::assertDsnComponent($host, 'DB_HOST');
        self::assertDsnComponent($dbname, 'DB_NAME');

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
        self::assertDsnComponent($host, 'DB_HOST');
        self::assertDsnComponent($dbname, 'DB_NAME');

        $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";

        $pdo = new \PDO($dsn, $user, $password, self::baseOptions());
        $pdo->exec("SET NAMES 'UTF8'");

        return new self($pdo);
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

    private static function databaseName(Env $env): string
    {
        $name = $env->string('DB_NAME');
        if ($name !== '') {
            return $name;
        }

        $name = $env->string('DB_DATABASE');
        if ($name !== '') {
            return $name;
        }

        throw new \InvalidArgumentException('DB_NAME ou DB_DATABASE doit être défini.');
    }

    private static function databasePort(Env $env, int $default): int
    {
        $raw = $env->get('DB_PORT');
        if ($raw === null || $raw === '') {
            return $default;
        }

        return $env->requireInt('DB_PORT');
    }

    private static function sqlitePath(Env $env): string
    {
        $path = $env->string('DB_PATH');
        if ($path !== '') {
            return $path;
        }

        $path = $env->string('DB_DATABASE');
        if ($path !== '') {
            return $path;
        }

        return $env->string('DB_NAME', ':memory:');
    }

    private static function assertPort(int $port): void
    {
        if ($port < 1 || $port > 65_535) {
            throw new \InvalidArgumentException('Le port DB doit être compris entre 1 et 65535.');
        }
    }

    /**
     * Empêche l'injection de paramètres dans le DSN PDO.
     *
     * Le DSN ("host=...;dbname=...;charset=...") sépare ses attributs par ";".
     * Un hôte ou un nom de base contenant ";" (ou un caractère de contrôle / NUL)
     * pourrait donc injecter ou écraser des attributs de connexion. Ces valeurs
     * proviennent normalement de la configuration de déploiement, mais on les
     * verrouille par principe de défense en profondeur (multi-tenant, etc.).
     */
    private static function assertDsnComponent(string $value, string $label): void
    {
        if (preg_match('/[;\x00-\x1f]/', $value) === 1) {
            throw new \InvalidArgumentException($label . ' contient des caractères interdits dans un DSN (";" ou caractère de contrôle).');
        }
    }
}
