# `SqliteAdapter`

Fichier source : `src/Adapter/SqliteAdapter.php`

Namespace : `Bdvvn\Database\Adapter`

## Rôle de la classe

`SqliteAdapter` contient les règles SQL propres à SQLite.

Elle hérite de `AbstractSqlAdapter`.

## Méthodes

### `quoteCharacter(): string`

Visibilité : `protected`

Renvoie le caractère utilisé ici pour protéger les noms SQLite :

```text
`
```

Exemple :

```text
articles
```

devient :

```text
`articles`
```

### `offsetWithoutLimit(int $offset): string`

Visibilité : `protected`

Construit un `OFFSET` sans vraie limite pour SQLite.

SQLite utilise cette forme :

```sql
 LIMIT -1 OFFSET n
```

`-1` veut dire ici : pas de limite réelle.

