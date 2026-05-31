# `Connection`

Fichier source : `src/Connection.php`

Namespace : `Bdvvn\Database`

## Rôle de la classe

`Connection` est le point d'entrée de la librairie.

C'est la classe que tu utilises pour :

- créer une connexion à la base ;
- obtenir l'objet PDO si besoin ;
- créer un `QueryBuilder` avec `from()` ;
- gérer des transactions.

Exemple :

```php
use Bdvvn\Database\Connection;

$db = Connection::sqlite('blog.sqlite');

$articles = $db->from('articles')->findAll();
```

## Ce que la classe garde en mémoire

| Propriété | Rôle |
|---|---|
| `$pdo` | L'objet PDO qui parle vraiment à la base de données. |
| `$adapter` | L'adaptateur SQL. Il connaît les différences entre MySQL, PostgreSQL et SQLite. |
| `$executor` | L'objet qui exécute vraiment les requêtes. |
| `$compiler` | L'objet qui transforme une requête construite en SQL. |
| `$validator` | L'objet qui vérifie les noms de tables et de colonnes. |

## Méthodes

### `__construct(\PDO $pdo, ?SqlAdapter $adapter = null, ?Executor $executor = null, ?Compiler $compiler = null, ?IdentifierValidator $validator = null)`

Visibilité : `public`

Cette méthode est appelée quand on fait `new Connection(...)`.

Elle reçoit au minimum un objet PDO.

Elle fait aussi une chose très importante : elle force PDO à lancer des exceptions quand une erreur arrive. Une exception est une erreur PHP que l'on peut attraper avec `try/catch`.

Si certains objets ne sont pas donnés, la méthode les crée toute seule :

- pas d'adaptateur : elle utilise `PdoAdapterFactory::fromPdo($pdo)` ;
- pas d'exécuteur : elle crée `PdoExecutor` ;
- pas de compilateur : elle crée `Compiler` ;
- pas de validateur : elle crée `IdentifierValidator`.

### `from(string $name, ?string $alias = null): QueryBuilder`

Visibilité : `public`

Crée un `QueryBuilder` pour une table.

Exemple :

```php
$db->from('articles');
$db->from('articles', 'a');
```

Ici, `a` est un alias. Un alias est un petit nom temporaire pour une table.

Résultat : un objet `QueryBuilder`.

### `pdo(): \PDO`

Visibilité : `public`

Renvoie l'objet PDO utilisé par la connexion.

Tu l'utilises seulement si tu as besoin de faire quelque chose que la librairie ne propose pas.

### `adapter(): SqlAdapter`

Visibilité : `public`

Renvoie l'adaptateur SQL utilisé.

Exemple : avec MySQL, l'adaptateur met les noms entre `` ` ``.

### `transaction(callable $callback): mixed`

Visibilité : `public`

Lance une transaction.

Une transaction permet de dire : "je veux que toutes ces actions réussissent ensemble, sinon on annule tout".

Exemple :

```php
$db->transaction(function (Connection $db): void {
    $db->from('articles')->insert(['titre' => 'Bonjour']);
    $db->from('logs')->insert(['message' => 'Article créé']);
});
```

Si tout réussit, la méthode fait `commit()`.

Si une erreur arrive, la méthode fait `rollBack()` puis relance l'erreur.

Si une transaction est déjà ouverte, elle n'en ouvre pas une deuxième. Elle exécute seulement la fonction donnée.

### `rollBackQuietly(): void`

Visibilité : `private`

Méthode interne.

Elle annule la transaction seulement si une transaction est encore active.

Cela évite une erreur si le code appelé a déjà fermé la transaction.

### `beginTransaction(): bool`

Visibilité : `public`

Démarre une transaction manuellement.

Renvoie `true` si PDO réussit.

### `commit(): bool`

Visibilité : `public`

Valide une transaction manuellement.

### `rollBack(): bool`

Visibilité : `public`

Annule une transaction manuellement.

### `inTransaction(): bool`

Visibilité : `public`

Indique si une transaction est déjà ouverte.

Renvoie `true` ou `false`.

### `fromEnv(?Env $env = null): self`

Visibilité : `public static`

Crée une connexion à partir des variables d'environnement.

Variables lues :

- `DB_DRIVER` ou `DB_CONNECTION` ;
- `DB_HOST` ;
- `DB_PORT` ;
- `DB_NAME` ou `DB_DATABASE` ;
- `DB_USER` ;
- `DB_PASSWORD` ;
- pour SQLite : `DB_PATH`, `DB_DATABASE` ou `DB_NAME`.

Drivers acceptés :

- `mysql` ;
- `mariadb` ;
- `pgsql` ;
- `postgres` ;
- `postgresql` ;
- `sqlite`.

Si aucun driver n'est donné, la méthode utilise `mysql`.

### `mysql(string $host, int $port, string $dbname, string $user, string $password): self`

Visibilité : `public static`

Crée une connexion MySQL.

Elle vérifie :

- que le port est entre `1` et `65535` ;
- que l'hôte et le nom de base ne contiennent pas de caractères dangereux pour le DSN.

Elle utilise `utf8mb4`, un encodage qui accepte aussi les emojis et beaucoup de caractères internationaux.

### `mariadb(string $host, int $port, string $dbname, string $user, string $password): self`

Visibilité : `public static`

Crée une connexion MariaDB.

Dans ce code, MariaDB utilise la même logique que MySQL.

### `postgresql(string $host, int $port, string $dbname, string $user, string $password): self`

Visibilité : `public static`

Crée une connexion PostgreSQL.

Elle vérifie aussi le port, l'hôte et le nom de base.

Après la connexion, elle demande à PostgreSQL d'utiliser l'encodage UTF-8.

### `pgsql(string $host, int $port, string $dbname, string $user, string $password): self`

Visibilité : `public static`

Alias de `postgresql()`.

Un alias est un autre nom pour faire la même chose.

### `sqlite(string $path): self`

Visibilité : `public static`

Crée une connexion SQLite.

`$path` est le chemin du fichier SQLite.

Tu peux aussi utiliser `:memory:` pour une base temporaire en mémoire.

La méthode active :

- les clés étrangères avec `PRAGMA foreign_keys = ON` ;
- le mode `WAL`, un mode SQLite qui améliore certains cas d'écriture et de lecture.

### `baseOptions(): array`

Visibilité : `private static`

Méthode interne.

Renvoie les options PDO communes à MySQL et PostgreSQL.

Elle ajoute aussi `PDO::ATTR_EMULATE_PREPARES => false`. Cela demande à PDO d'utiliser de vraies requêtes préparées quand le driver le permet.

### `sqliteOptions(): array`

Visibilité : `private static`

Méthode interne.

Renvoie les options PDO de base :

- les erreurs PDO deviennent des exceptions ;
- les résultats sont renvoyés en tableaux associatifs.

Un tableau associatif est un tableau avec des clés texte, par exemple `['id' => 1]`.

### `databaseName(Env $env): string`

Visibilité : `private static`

Méthode interne utilisée par `fromEnv()`.

Elle cherche le nom de la base dans :

1. `DB_NAME` ;
2. `DB_DATABASE`.

Si rien n'est trouvé, elle lance une exception.

### `databasePort(Env $env, int $default): int`

Visibilité : `private static`

Méthode interne utilisée par `fromEnv()`.

Si `DB_PORT` est absent ou vide, elle renvoie le port par défaut.

Sinon elle lit `DB_PORT` comme un entier.

### `sqlitePath(Env $env): string`

Visibilité : `private static`

Méthode interne utilisée par `fromEnv()` pour SQLite.

Elle cherche le chemin de la base dans :

1. `DB_PATH` ;
2. `DB_DATABASE` ;
3. `DB_NAME`.

Si rien n'est trouvé, elle renvoie `:memory:`.

### `assertPort(int $port): void`

Visibilité : `private static`

Méthode interne.

Elle vérifie que le port est compris entre `1` et `65535`.

Sinon elle lance une exception.

### `assertDsnComponent(string $value, string $label): void`

Visibilité : `private static`

Méthode interne de sécurité.

Elle vérifie qu'une partie du DSN ne contient pas :

- `;` ;
- caractère de contrôle ;
- caractère NUL.

Le but est d'empêcher quelqu'un d'ajouter des options cachées dans la chaîne de connexion PDO.

