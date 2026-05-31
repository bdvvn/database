# `QueryBuilder`

Fichier source : `src/QueryBuilder.php`

Namespace : `Bdvvn\Database`

## Rôle de la classe

`QueryBuilder` veut dire "constructeur de requête".

Cette classe te permet de construire une requête SQL avec des méthodes PHP :

```php
$db->from('articles')
    ->where('publie', '=', true)
    ->orderBy('id', 'DESC')
    ->findAll();
```

Elle ne parle pas directement à la base. Elle fait surtout trois choses :

1. elle vérifie les noms de tables et de colonnes ;
2. elle stocke les morceaux de requête dans `QueryState` ;
3. au moment de lire ou écrire, elle demande à `Compiler` de produire du SQL puis à `Executor` de l'exécuter.

## Point important : objet immuable

Le `QueryBuilder` est immuable.

Cela veut dire qu'une méthode comme `where()` ne modifie pas l'objet actuel. Elle renvoie une copie avec la nouvelle condition.

Exemple :

```php
$base = $db->from('articles')->where('publie', '=', true);

$recents = $base->orderBy('id', 'DESC')->limit(5);
$total = $base->count();
```

Ici, `$base` reste inchangé.

## Méthodes de construction

### `__construct(Executor $executor, Compiler $compiler, IdentifierValidator $validator, string $table, ?string $alias = null)`

Visibilité : `public`

Crée un constructeur de requête.

Normalement tu ne l'appelles pas toi-même. Tu utilises plutôt :

```php
$db->from('articles');
```

La méthode vérifie le nom de table et l'alias si un alias est donné.

### `select(string ...$columns): static`

Visibilité : `public`

Choisit les colonnes à lire.

Exemple :

```php
$db->from('articles')->select('id', 'titre')->findAll();
```

`...$columns` veut dire que tu peux donner plusieurs arguments.

### `selectRaw(string $expression, array $bindings = []): static`

Visibilité : `public`

Ajoute une expression SQL brute dans la partie `SELECT`.

Exemple :

```php
$db->from('articles')->selectRaw('COUNT(*) AS total')->find();
```

`Raw` veut dire "brut". La librairie n'analyse pas toute l'expression. Il faut donc l'utiliser avec prudence.

Si l'expression contient des valeurs variables, utilise des `?` et des bindings :

```php
->selectRaw('vues * ? AS score', [2])
```

### `addSelect(string ...$columns): static`

Visibilité : `public`

Ajoute des colonnes à celles déjà choisies.

Exemple :

```php
$query = $db->from('articles')->select('id');
$query = $query->addSelect('titre');
```

### `join(string $table, string $first, string $operator, string $second): static`

Visibilité : `public`

Ajoute une jointure `INNER JOIN`.

Une jointure relie deux tables.

Exemple :

```php
->join('auteurs', 'auteurs.id', '=', 'articles.auteur_id')
```

### `leftJoin(string $table, string $first, string $operator, string $second): static`

Visibilité : `public`

Ajoute une jointure `LEFT JOIN`.

Un `LEFT JOIN` garde les lignes de la table de gauche, même si rien ne correspond dans la table jointe.

### `rightJoin(string $table, string $first, string $operator, string $second): static`

Visibilité : `public`

Ajoute une jointure `RIGHT JOIN`.

Un `RIGHT JOIN` garde les lignes de la table de droite, même si rien ne correspond dans la table principale.

### `crossJoin(string $table): static`

Visibilité : `public`

Ajoute une jointure `CROSS JOIN`.

Un `CROSS JOIN` combine chaque ligne de la première table avec chaque ligne de l'autre table.

### `joinRaw(string $sql, array $bindings = []): static`

Visibilité : `public`

Ajoute une jointure écrite à la main.

Exemple :

```php
->joinRaw('JOIN auteurs ON auteurs.id = articles.auteur_id AND auteurs.actif = ?', [true])
```

Attention : comme c'est du SQL brut, il faut éviter d'y mettre une valeur venant directement d'un utilisateur.

### `addJoin(string $type, string $table, string $first, string $operator, string $second): static`

Visibilité : `private`

Méthode interne utilisée par `join()`, `leftJoin()` et `rightJoin()`.

Elle vérifie :

- le nom de la table ;
- les deux colonnes ;
- l'opérateur SQL.

Puis elle fabrique le fragment SQL de jointure.

## Méthodes `WHERE`

### `where(string $column, string $operator, mixed $value): static`

Visibilité : `public`

Ajoute une condition avec `AND`.

Exemple :

```php
->where('id', '=', 10)
```

Si `$value` vaut `null`, la méthode lance une exception. En SQL, il faut utiliser `IS NULL`, donc la bonne méthode est `whereNull()`.

### `orWhere(string $column, string $operator, mixed $value): static`

Visibilité : `public`

Ajoute une condition avec `OR`.

Exemple :

```php
->where('role', '=', 'admin')
->orWhere('role', '=', 'editor')
```

### `whereNull(string $column): static`

Visibilité : `public`

Ajoute une condition `colonne IS NULL`.

Cela veut dire : la colonne ne contient aucune valeur.

### `whereNotNull(string $column): static`

Visibilité : `public`

Ajoute une condition `colonne IS NOT NULL`.

Cela veut dire : la colonne contient une valeur.

### `orWhereNull(string $column): static`

Visibilité : `public`

Même idée que `whereNull()`, mais avec `OR`.

### `orWhereNotNull(string $column): static`

Visibilité : `public`

Même idée que `whereNotNull()`, mais avec `OR`.

### `whereIn(string $column, array $values): static`

Visibilité : `public`

Ajoute une condition `colonne IN (...)`.

Cela veut dire : la colonne doit être dans une liste de valeurs.

Exemple :

```php
->whereIn('id', [1, 2, 3])
```

Si la liste est vide, la méthode ajoute `1 = 0`, donc la condition est toujours fausse.

### `whereNotIn(string $column, array $values): static`

Visibilité : `public`

Ajoute une condition `colonne NOT IN (...)`.

Cela veut dire : la colonne ne doit pas être dans la liste.

Si la liste est vide, la méthode ajoute `1 = 1`, donc la condition est toujours vraie.

### `orWhereIn(string $column, array $values): static`

Visibilité : `public`

Même idée que `whereIn()`, mais avec `OR`.

### `orWhereNotIn(string $column, array $values): static`

Visibilité : `public`

Même idée que `whereNotIn()`, mais avec `OR`.

### `whereBetween(string $column, mixed $min, mixed $max): static`

Visibilité : `public`

Ajoute une condition `colonne BETWEEN ? AND ?`.

Cela veut dire : la valeur doit être entre `$min` et `$max`.

### `whereNotBetween(string $column, mixed $min, mixed $max): static`

Visibilité : `public`

Ajoute une condition `colonne NOT BETWEEN ? AND ?`.

Cela veut dire : la valeur ne doit pas être entre `$min` et `$max`.

### `orWhereBetween(string $column, mixed $min, mixed $max): static`

Visibilité : `public`

Même idée que `whereBetween()`, mais avec `OR`.

### `orWhereNotBetween(string $column, mixed $min, mixed $max): static`

Visibilité : `public`

Même idée que `whereNotBetween()`, mais avec `OR`.

### `whereRaw(string $sql, array $bindings = []): static`

Visibilité : `public`

Ajoute une condition SQL brute avec `AND`.

Exemple :

```php
->whereRaw('LENGTH(titre) > ?', [10])
```

### `orWhereRaw(string $sql, array $bindings = []): static`

Visibilité : `public`

Ajoute une condition SQL brute avec `OR`.

### `addWhere(string $boolean, string $column, string $operator, mixed $value): static`

Visibilité : `private`

Méthode interne utilisée par `where()` et `orWhere()`.

Elle vérifie la colonne, vérifie l'opérateur, refuse `null`, puis ajoute le SQL avec un `?`.

### `addWhereNull(string $boolean, string $column, string $nullOp): static`

Visibilité : `private`

Méthode interne utilisée par les méthodes `whereNull` et `whereNotNull`.

Elle ajoute `IS NULL` ou `IS NOT NULL`.

### `addWhereIn(string $boolean, string $column, array $values, string $inOp): static`

Visibilité : `private`

Méthode interne utilisée par les méthodes `whereIn` et `whereNotIn`.

Elle crée le bon nombre de `?`.

Exemple avec trois valeurs :

```sql
`id` IN (?, ?, ?)
```

### `addWhereBetween(string $boolean, string $column, string $betweenOp, mixed $min, mixed $max): static`

Visibilité : `private`

Méthode interne utilisée par les méthodes `whereBetween` et `whereNotBetween`.

Elle ajoute deux valeurs : minimum et maximum.

## Méthodes `GROUP BY` et `HAVING`

### `groupBy(string ...$columns): static`

Visibilité : `public`

Ajoute un `GROUP BY`.

`GROUP BY` regroupe des lignes qui ont la même valeur dans une ou plusieurs colonnes.

### `groupByRaw(string $expression, array $bindings = []): static`

Visibilité : `public`

Ajoute un `GROUP BY` brut.

À utiliser seulement si `groupBy()` ne suffit pas.

### `having(string $column, string $operator, mixed $value): static`

Visibilité : `public`

Ajoute une condition `HAVING` avec `AND`.

`HAVING` ressemble à `WHERE`, mais après un `GROUP BY`.

### `orHaving(string $column, string $operator, mixed $value): static`

Visibilité : `public`

Ajoute une condition `HAVING` avec `OR`.

### `havingRaw(string $sql, array $bindings = []): static`

Visibilité : `public`

Ajoute une condition `HAVING` brute.

### `addHaving(string $boolean, string $column, string $operator, mixed $value): static`

Visibilité : `private`

Méthode interne utilisée par `having()` et `orHaving()`.

Elle vérifie la colonne, l'opérateur, refuse `null`, puis ajoute la condition.

## Méthodes `ORDER BY`, `LIMIT`, `OFFSET`

### `orderBy(string $column, string $direction = 'ASC'): static`

Visibilité : `public`

Ajoute un tri.

`ASC` veut dire ordre croissant.

`DESC` veut dire ordre décroissant.

Exemple :

```php
->orderBy('id', 'DESC')
```

Si la direction n'est pas `ASC` ou `DESC`, la méthode lance une exception.

### `orderByRaw(string $expression, array $bindings = []): static`

Visibilité : `public`

Ajoute un tri écrit à la main.

Exemple :

```php
->orderByRaw('ABS(score - ?) ASC', [100])
```

### `limit(int $limit): static`

Visibilité : `public`

Limite le nombre de lignes.

Exemple :

```php
->limit(10)
```

Une valeur négative est refusée.

### `offset(int $offset): static`

Visibilité : `public`

Ignore les premières lignes.

Exemple :

```php
->offset(20)
```

Une valeur négative est refusée.

## Méthodes de lecture

### `find(): ?array`

Visibilité : `public`

Exécute un `SELECT` et renvoie une seule ligne.

Si rien n'est trouvé, renvoie `null`.

La méthode force `LIMIT 1`.

Si `limit(0)` a été demandé, elle renvoie directement `null` sans interroger la base.

### `findAll(): array`

Visibilité : `public`

Exécute un `SELECT` et renvoie toutes les lignes.

Le résultat est une liste de tableaux associatifs.

### `count(): int`

Visibilité : `public`

Compte le nombre de résultats.

Elle utilise `COUNT(*)`.

Si la base renvoie une valeur non numérique, la méthode renvoie `0`.

### `exists(): bool`

Visibilité : `public`

Vérifie s'il existe au moins une ligne.

Renvoie `true` si une ligne existe, sinon `false`.

Si `limit(0)` a été demandé, elle renvoie directement `false`.

## Méthodes d'écriture

### `insert(array $data): bool`

Visibilité : `public`

Insère une nouvelle ligne.

Exemple :

```php
$db->from('articles')->insert([
    'titre' => 'Bonjour',
    'publie' => true,
]);
```

`$data` doit contenir au moins une colonne.

Les clés du tableau doivent être des noms de colonnes simples, par exemple `titre`, pas `articles.titre`.

Renvoie `true` si l'exécution réussit.

### `update(array $data, bool $allowEmptyWhere = false): int`

Visibilité : `public`

Modifie des lignes.

Exemple :

```php
$db->from('articles')
    ->where('id', '=', 1)
    ->update(['titre' => 'Nouveau titre']);
```

Par sécurité, `update()` refuse de fonctionner sans `WHERE`, sauf si tu passes :

```php
->update(['publie' => false], allowEmptyWhere: true)
```

La méthode refuse aussi `JOIN`, `GROUP BY`, `HAVING`, `ORDER BY`, `LIMIT`, `OFFSET` et les alias de table.

Elle renvoie le nombre de lignes modifiées.

### `delete(bool $allowEmptyWhere = false): int`

Visibilité : `public`

Supprime des lignes.

Exemple :

```php
$db->from('articles')
    ->where('id', '=', 1)
    ->delete();
```

Par sécurité, `delete()` refuse de fonctionner sans `WHERE`, sauf si tu passes :

```php
->delete(allowEmptyWhere: true)
```

Elle renvoie le nombre de lignes supprimées.

### `lastInsertId(?string $sequence = null): ?string`

Visibilité : `public`

Renvoie l'identifiant de la dernière ligne insérée.

Avec PostgreSQL, on peut parfois donner le nom d'une séquence.

Si aucun identifiant n'est disponible, renvoie `null`.

## Méthodes d'introspection

Introspection veut dire : regarder ce qui a été préparé, sans forcément l'exécuter.

### `toSql(?int $forceLimit = null): string`

Visibilité : `public`

Renvoie le SQL généré.

Exemple :

```php
$sql = $db->from('articles')->where('id', '=', 1)->toSql();
```

### `getBindings(): array`

Visibilité : `public`

Renvoie les valeurs qui seront attachées aux `?`.

Exemple :

```php
$query = $db->from('articles')->where('id', '=', 1);

$query->toSql();       // SELECT * FROM `articles` WHERE `id` = ?
$query->getBindings(); // [1]
```

## Méthodes internes

### `withState(QueryState $state): static`

Visibilité : `private`

Crée une copie du `QueryBuilder` avec un nouvel état.

C'est cette méthode qui rend le `QueryBuilder` immuable.

### `assertDmlClausesSupported(string $method): void`

Visibilité : `private`

Vérifie si `update()` ou `delete()` peut être exécutée.

Elle refuse :

- les alias de table ;
- les jointures ;
- `GROUP BY` ;
- `HAVING` ;
- `ORDER BY` ;
- `LIMIT` ;
- `OFFSET`.

Le but est d'éviter du SQL qui ne marche pas pareil selon la base.

### `assertRawFragment(string $fragment, string $method): void`

Visibilité : `private static`

Vérifie un fragment SQL brut.

Elle refuse :

- une chaîne vide ;
- un octet NUL.

Elle ne vérifie pas tout le SQL. Donc les méthodes `Raw` restent à utiliser avec prudence.

### `quoteQualified(string $name): string`

Visibilité : `private`

Demande au `Compiler` de protéger un nom de table ou de colonne.

Exemple :

```text
articles.id
```

peut devenir :

```text
`articles`.`id`
```

avec MySQL ou SQLite.

