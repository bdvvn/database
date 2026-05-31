# `QueryState`

Fichier source : `src/Query/QueryState.php`

Namespace : `Bdvvn\Database\Query`

## Rôle de la classe

`QueryState` garde l'état d'une requête pendant sa construction.

`State` veut dire "état".

Cette classe ne vérifie pas les noms et n'exécute rien.

Elle stocke simplement :

- la table ;
- l'alias ;
- les colonnes sélectionnées ;
- les jointures ;
- les conditions ;
- les groupes ;
- les tris ;
- les limites ;
- les valeurs à attacher aux `?`.

La classe est `readonly`, donc elle est immuable : quand on ajoute quelque chose, on crée un nouvel objet `QueryState`.

## Propriétés publiques

| Propriété | Rôle |
|---|---|
| `$table` | Table principale de la requête. |
| `$alias` | Alias optionnel de la table. |
| `$selects` | Liste des colonnes ou expressions dans `SELECT`. |
| `$rawSelectBindings` | Valeurs des `selectRaw()`. |
| `$joins` | Liste des jointures. |
| `$joinBindings` | Valeurs des `joinRaw()`. |
| `$wheres` | Liste des conditions `WHERE`. |
| `$whereBindings` | Valeurs des conditions `WHERE`. |
| `$groups` | Liste des `GROUP BY`. |
| `$groupBindings` | Valeurs des `groupByRaw()`. |
| `$havings` | Liste des conditions `HAVING`. |
| `$havingBindings` | Valeurs des conditions `HAVING`. |
| `$orders` | Liste des tris `ORDER BY`. |
| `$orderBindings` | Valeurs des `orderByRaw()`. |
| `$limit` | Nombre maximum de lignes. |
| `$offset` | Nombre de lignes à ignorer au début. |

## Méthodes

### `__construct(string $table, ?string $alias = null, array $selects = [], array $rawSelectBindings = [], array $joins = [], array $joinBindings = [], array $wheres = [], array $whereBindings = [], array $groups = [], array $groupBindings = [], array $havings = [], array $havingBindings = [], array $orders = [], array $orderBindings = [], ?int $limit = null, ?int $offset = null)`

Visibilité : `public`

Crée un état de requête.

Les seuls arguments obligatoires sont :

- `$table` ;
- éventuellement `$alias`.

Toutes les listes commencent vides.

### `withSelects(array $selects, array $bindings = []): self`

Visibilité : `public`

Renvoie un nouvel état avec une nouvelle liste de colonnes `SELECT`.

Cette méthode remplace les colonnes précédentes.

### `withAddedSelects(array $selects, array $bindings = []): self`

Visibilité : `public`

Renvoie un nouvel état avec des colonnes `SELECT` ajoutées à la fin.

Elle garde les anciennes colonnes.

### `withAddedJoin(string $joinSql, array $bindings = []): self`

Visibilité : `public`

Renvoie un nouvel état avec une jointure ajoutée.

Si la jointure contient des `?`, les valeurs sont ajoutées dans `$joinBindings`.

### `withAddedWhere(string $boolean, string $sql, array $bindings = []): self`

Visibilité : `public`

Renvoie un nouvel état avec une condition `WHERE` ajoutée.

`$boolean` contient `AND` ou `OR`.

### `withAddedGroups(array $groups, array $bindings = []): self`

Visibilité : `public`

Renvoie un nouvel état avec des groupes ajoutés.

Les groupes servent à construire `GROUP BY`.

### `withAddedHaving(string $boolean, string $sql, array $bindings = []): self`

Visibilité : `public`

Renvoie un nouvel état avec une condition `HAVING` ajoutée.

`$boolean` contient `AND` ou `OR`.

### `withAddedOrder(string $order, array $bindings = []): self`

Visibilité : `public`

Renvoie un nouvel état avec un tri ajouté.

Les tris servent à construire `ORDER BY`.

### `withLimit(?int $limit): self`

Visibilité : `public`

Renvoie un nouvel état avec une limite.

`null` veut dire : pas de limite.

### `withOffset(?int $offset): self`

Visibilité : `public`

Renvoie un nouvel état avec un offset.

`offset` veut dire : nombre de lignes à ignorer au début.

### `selectBindings(): array`

Visibilité : `public`

Renvoie toutes les valeurs nécessaires pour un `SELECT` complet.

L'ordre est très important :

1. valeurs de `SELECT raw` ;
2. valeurs des jointures ;
3. valeurs des `WHERE` ;
4. valeurs des `GROUP BY raw` ;
5. valeurs des `HAVING` ;
6. valeurs des `ORDER BY raw`.

Cet ordre doit correspondre à l'ordre des `?` dans le SQL.

### `filteringBindings(): array`

Visibilité : `public`

Renvoie seulement les valeurs nécessaires pour `FROM`, `JOIN` et `WHERE`.

Cette méthode est utilisée pour un `COUNT(*)` simple.

### `groupedBindings(): array`

Visibilité : `public`

Renvoie les valeurs jusqu'à `HAVING`.

Elle ne renvoie pas les valeurs de `SELECT raw` ni de `ORDER BY raw`.

Cette méthode est utile pour `COUNT` avec groupes et pour `EXISTS`.

### `isPlainConditional(): bool`

Visibilité : `public`

Indique si la requête contient seulement des conditions simples.

Elle renvoie `true` si la requête n'a pas :

- de `JOIN` ;
- de `GROUP BY` ;
- de `HAVING` ;
- de `ORDER BY` ;
- de `LIMIT` ;
- de `OFFSET`.

Cette méthode sert à vérifier si `UPDATE` et `DELETE` peuvent être utilisés sans comportement différent selon les bases.
