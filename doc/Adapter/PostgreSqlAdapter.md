# `PostgreSqlAdapter`

Fichier source : `src/Adapter/PostgreSqlAdapter.php`

Namespace : `Bdvvn\Database\Adapter`

## Rôle de la classe

`PostgreSqlAdapter` contient les règles SQL propres à PostgreSQL.

Elle hérite de `AbstractSqlAdapter`.

## Méthodes

### `quoteCharacter(): string`

Visibilité : `protected`

Renvoie le caractère utilisé par PostgreSQL pour protéger les noms :

```text
"
```

Exemple :

```text
articles
```

devient :

```text
"articles"
```

La classe ne redéfinit pas `offsetWithoutLimit()`, car la version de `AbstractSqlAdapter` convient à PostgreSQL.

