# `IdentifierValidator`

Fichier source : `src/Query/IdentifierValidator.php`

Namespace : `Bdvvn\Database\Query`

## Rôle de la classe

`IdentifierValidator` vérifie les identifiants SQL.

Un identifiant SQL est un nom comme :

- `articles` ;
- `id` ;
- `articles.id` ;
- `public.articles.id`.

Pourquoi vérifier ?

Parce que les noms de tables et de colonnes ne peuvent pas être remplacés par des `?` dans PDO.

Les valeurs peuvent être protégées comme ça :

```sql
WHERE email = ?
```

Mais les noms ne peuvent pas :

```sql
SELECT ? FROM ?
```

Donc la librairie refuse tout nom bizarre avant de construire le SQL.

## Règles acceptées

Un segment de nom doit :

- commencer par une lettre ou `_` ;
- contenir seulement lettres, chiffres et `_` ;
- faire au maximum 64 caractères.

Un nom qualifié peut avoir plusieurs segments séparés par des points.

Exemples acceptés :

```text
id
articles
articles.id
public.articles.id
```

Exemples refusés :

```text
articles; DROP TABLE users
articles id
1article
articles.*
```

## Constantes internes

| Constante | Rôle |
|---|---|
| `QUALIFIED_RE` | Expression régulière pour un nom qualifié, avec des points possibles. |
| `SIMPLE_RE` | Expression régulière pour un nom simple, sans point. |
| `MAX_SEGMENT_LENGTH` | Longueur maximum de chaque morceau du nom : 64 caractères. |

Une expression régulière est une règle de recherche dans du texte.

## Méthodes

### `assertQualified(string $name): void`

Visibilité : `public`

Vérifie un nom éventuellement qualifié.

Exemples acceptés :

```text
articles
articles.id
schema.articles.id
```

Si le nom est invalide, la méthode lance une `InvalidArgumentException`.

### `assertAllQualified(array $names): void`

Visibilité : `public`

Vérifie plusieurs noms qualifiés.

Elle appelle `assertQualified()` pour chaque nom.

### `assertSimple(int|string $name): void`

Visibilité : `public`

Vérifie un nom simple, sans point.

Cette méthode est utilisée pour les colonnes de `INSERT` et `UPDATE`.

Exemple accepté :

```text
titre
```

Exemple refusé :

```text
articles.titre
```

Si `$name` n'est pas une chaîne, la méthode refuse aussi.

### `segmentsWithinLimit(string $name): bool`

Visibilité : `private`

Méthode interne.

Elle coupe le nom avec les points, puis vérifie que chaque morceau fait au maximum 64 caractères.

Exemple :

```text
public.articles.id
```

contient trois segments :

- `public` ;
- `articles` ;
- `id`.

