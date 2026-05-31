# `MySqlAdapter`

Fichier source : `src/Adapter/MySqlAdapter.php`

Namespace : `Bdvvn\Database\Adapter`

## Rôle de la classe

`MySqlAdapter` contient les règles SQL propres à MySQL et MariaDB.

Elle hérite de `AbstractSqlAdapter`.

Hériter veut dire : reprendre le code de la classe parent et remplacer seulement ce qui change.

## Méthodes

### `quoteCharacter(): string`

Visibilité : `protected`

Renvoie le caractère utilisé par MySQL pour protéger les noms :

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

Construit un `OFFSET` sans vraie limite pour MySQL.

MySQL ne supporte pas simplement :

```sql
OFFSET 10
```

sans `LIMIT`.

La méthode renvoie donc :

```sql
 LIMIT 18446744073709551615 OFFSET n
```

Le très grand nombre sert à dire : "prends quasiment tout, mais ignore les premières lignes".

