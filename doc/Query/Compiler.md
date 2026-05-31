# `Compiler`

Fichier source : `src/Query/Compiler.php`

Namespace : `Bdvvn\Database\Query`

## Rôle de la classe

`Compiler` transforme un `QueryState` en vraie requête SQL.

`QueryState` contient des morceaux : table, colonnes, conditions, tri, limite, etc.

`Compiler` assemble ces morceaux dans le bon ordre.

Il renvoie toujours un `CompiledQuery`, c'est-à-dire :

- le SQL ;
- les valeurs à attacher aux `?`.

## Dépendance principale

Le constructeur reçoit un `SqlAdapter`.

L'adaptateur sait écrire les différences entre les bases.

Exemple :

- MySQL protège un nom avec `` `nom` `` ;
- PostgreSQL protège un nom avec `"nom"`.

## Méthodes publiques

### `__construct(SqlAdapter $adapter)`

Visibilité : `public`

Crée le compilateur avec un adaptateur SQL.

### `compileSelect(QueryState $state, ?int $forceLimit = null): CompiledQuery`

Visibilité : `public`

Crée une requête `SELECT`.

Elle assemble dans cet ordre :

1. `SELECT` ;
2. `FROM` ;
3. `JOIN` ;
4. `WHERE` ;
5. `GROUP BY` ;
6. `HAVING` ;
7. `ORDER BY` ;
8. `LIMIT` et `OFFSET`.

Si aucune colonne n'est choisie, elle utilise `*`.

Si `$forceLimit` est donné, il remplace la limite stockée dans l'état.

Exemple : `find()` utilise `forceLimit: 1` pour lire une seule ligne.

### `compileCount(QueryState $state): CompiledQuery`

Visibilité : `public`

Crée une requête qui compte les lignes.

Cas simple :

```sql
SELECT COUNT(*) FROM ...
```

Cas avec `GROUP BY` ou `HAVING` :

La méthode crée une sous-requête.

Une sous-requête est une requête placée dans une autre requête.

Cela permet de compter correctement les groupes.

### `compileExists(QueryState $state): CompiledQuery`

Visibilité : `public`

Crée une requête qui vérifie si une ligne existe.

Elle fait un `SELECT 1` avec `LIMIT 1`.

Si la base trouve une ligne, cela suffit pour dire "oui, ça existe".

### `compileInsert(QueryState $state, array $data): CompiledQuery`

Visibilité : `public`

Crée une requête `INSERT`.

Exemple :

```php
['titre' => 'Bonjour', 'publie' => true]
```

devient l'idée suivante :

```sql
INSERT INTO `articles` (`titre`, `publie`) VALUES (?, ?)
```

Les valeurs seront dans les bindings :

```php
['Bonjour', true]
```

### `compileUpdate(QueryState $state, array $data): CompiledQuery`

Visibilité : `public`

Crée une requête `UPDATE`.

Exemple :

```sql
UPDATE `articles` SET `titre` = ? WHERE `id` = ?
```

Les bindings contiennent d'abord les nouvelles valeurs, puis les valeurs du `WHERE`.

### `compileDelete(QueryState $state): CompiledQuery`

Visibilité : `public`

Crée une requête `DELETE`.

Exemple :

```sql
DELETE FROM `articles` WHERE `id` = ?
```

### `quoteQualified(string $name): string`

Visibilité : `public`

Protège un nom qui peut contenir des points.

Exemple avec MySQL :

```text
articles.id
```

devient :

```text
`articles`.`id`
```

Le point sert à séparer une table et une colonne, ou un schéma et une table.

## Méthodes privées

### `fromClause(QueryState $state): string`

Visibilité : `private`

Construit la partie `FROM`.

Si un alias existe, il ajoute `AS alias`.

Exemple :

```sql
FROM `articles` AS `a`
```

### `buildJoins(QueryState $state): string`

Visibilité : `private`

Construit les jointures.

S'il n'y a aucune jointure, renvoie une chaîne vide.

### `buildWheres(QueryState $state): string`

Visibilité : `private`

Construit la partie `WHERE`.

Elle délègue à `buildClauseList()`.

### `buildGroups(QueryState $state): string`

Visibilité : `private`

Construit la partie `GROUP BY`.

S'il n'y a aucun groupe, renvoie une chaîne vide.

### `buildHavings(QueryState $state): string`

Visibilité : `private`

Construit la partie `HAVING`.

Elle délègue à `buildClauseList()`.

### `buildOrders(QueryState $state): string`

Visibilité : `private`

Construit la partie `ORDER BY`.

S'il n'y a aucun tri, renvoie une chaîne vide.

### `buildClauseList(array $clauses, string $keyword): string`

Visibilité : `private`

Méthode interne utilisée pour `WHERE` et `HAVING`.

Elle reçoit une liste de clauses.

Pour la première clause, elle n'ajoute pas `AND` ou `OR` devant.

Pour les suivantes, elle ajoute le mot logique stocké dans la clause.

Exemple :

```sql
WHERE `publie` = ? AND `id` > ?
```

