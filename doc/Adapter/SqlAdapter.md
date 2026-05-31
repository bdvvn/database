# `SqlAdapter`

Fichier source : `src/Adapter/SqlAdapter.php`

Namespace : `Bdvvn\Database\Adapter`

## Rôle de l'interface

`SqlAdapter` est une interface.

Elle décrit ce qu'un adaptateur SQL doit savoir faire.

Un adaptateur SQL sert à gérer les petites différences entre les bases.

Par exemple :

- MySQL protège les noms avec `` ` `` ;
- PostgreSQL protège les noms avec `"` ;
- SQLite a une manière spéciale d'écrire `OFFSET` sans `LIMIT`.

## Méthodes

### `quoteIdentifier(string $identifier): string`

Visibilité : `public`

Protège un nom SQL.

Exemple avec MySQL :

```text
articles
```

devient :

```text
`articles`
```

Un identifiant est un nom de table, de colonne ou d'alias.

### `limitOffset(?int $limit, ?int $offset): string`

Visibilité : `public`

Construit la fin d'une requête avec `LIMIT` et `OFFSET`.

Exemples :

```sql
 LIMIT 10
 LIMIT 10 OFFSET 20
 OFFSET 20
```

La chaîne exacte peut changer selon la base SQL.

