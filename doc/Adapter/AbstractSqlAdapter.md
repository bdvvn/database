# `AbstractSqlAdapter`

Fichier source : `src/Adapter/AbstractSqlAdapter.php`

Namespace : `Bdvvn\Database\Adapter`

## Rôle de la classe

`AbstractSqlAdapter` est une classe abstraite.

Elle contient la logique commune des adaptateurs SQL.

Les classes enfants doivent seulement préciser les différences.

Classes enfants :

- `MySqlAdapter` ;
- `PostgreSqlAdapter` ;
- `SqliteAdapter`.

## Méthodes publiques

### `quoteIdentifier(string $identifier): string`

Visibilité : `public`

Protège un identifiant SQL avec le caractère de citation de la base.

La méthode appelle `quoteCharacter()` pour savoir quel caractère utiliser.

Elle double aussi ce caractère s'il existe déjà dans le nom.

Exemple si le caractère est `` ` `` :

```text
nom
```

devient :

```text
`nom`
```

### `limitOffset(?int $limit, ?int $offset): string`

Visibilité : `public`

Construit la partie `LIMIT` et `OFFSET`.

Cas possibles :

| `$limit` | `$offset` | Résultat |
|---|---|---|
| `null` | `null` | chaîne vide |
| nombre | `null` | ` LIMIT nombre` |
| nombre | nombre | ` LIMIT nombre OFFSET nombre` |
| `null` | nombre | utilise `offsetWithoutLimit()` |

La méthode refuse les nombres négatifs.

## Méthodes protégées

### `quoteCharacter(): string`

Visibilité : `protected abstract`

Méthode à définir dans les classes enfants.

Elle doit renvoyer le caractère utilisé pour protéger les noms SQL.

Exemples :

- MySQL : `` ` `` ;
- PostgreSQL : `"`.

`abstract` veut dire que cette classe déclare la méthode, mais ne donne pas son code.

### `offsetWithoutLimit(int $offset): string`

Visibilité : `protected`

Construit un `OFFSET` quand il n'y a pas de `LIMIT`.

Par défaut, la méthode renvoie :

```sql
 OFFSET n
```

MySQL et SQLite redéfinissent cette méthode parce qu'ils ont besoin d'une syntaxe spéciale.

