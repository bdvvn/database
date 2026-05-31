# `PdoExecutor`

Fichier source : `src/Execution/PdoExecutor.php`

Namespace : `Bdvvn\Database\Execution`

## Rôle de la classe

`PdoExecutor` est l'implémentation concrète de `Executor` avec PDO.

Implémentation veut dire : la classe fait réellement ce que l'interface promet.

Cette classe :

1. prépare le SQL avec PDO ;
2. attache les valeurs aux `?` ;
3. exécute la requête ;
4. transforme le résultat en tableau PHP.

## Méthodes publiques

### `__construct(\PDO $pdo)`

Visibilité : `public`

Crée l'exécuteur avec un objet PDO.

PDO est l'outil PHP standard pour parler aux bases de données.

### `fetchOne(string $sql, array $bindings): ?array`

Visibilité : `public`

Exécute une requête et récupère une seule ligne.

Si PDO renvoie une ligne, la méthode la convertit en tableau associatif propre.

Si PDO ne trouve rien, la méthode renvoie `null`.

### `fetchAll(string $sql, array $bindings): array`

Visibilité : `public`

Exécute une requête et récupère toutes les lignes.

Chaque ligne est convertie en tableau associatif.

Si aucune ligne n'est trouvée, renvoie un tableau vide.

### `fetchValue(string $sql, array $bindings): mixed`

Visibilité : `public`

Exécute une requête et renvoie la première colonne de la première ligne.

Exemple avec :

```sql
SELECT COUNT(*) FROM articles
```

La méthode renvoie le nombre.

### `execute(string $sql, array $bindings): int`

Visibilité : `public`

Exécute une requête et renvoie `rowCount()`.

`rowCount()` est le nombre de lignes touchées par la requête.

### `lastInsertId(?string $sequence = null): ?string`

Visibilité : `public`

Demande à PDO le dernier identifiant inséré.

Si PDO renvoie `false` ou une chaîne vide, la méthode renvoie `null`.

## Méthodes privées

### `run(string $sql, array $bindings): \PDOStatement`

Visibilité : `private`

Méthode centrale de la classe.

Elle fait ces étapes :

1. prépare le SQL avec `$pdo->prepare($sql)` ;
2. vérifie que la préparation a réussi ;
3. attache chaque valeur avec `bindValue()` ;
4. exécute la requête ;
5. renvoie l'objet `PDOStatement`.

`PDOStatement` représente une requête préparée par PDO.

Si la préparation ou l'exécution échoue, la méthode lance une exception.

### `paramType(mixed $value): int`

Visibilité : `private static`

Choisit le type PDO à utiliser pour une valeur.

| Valeur PHP | Type PDO |
|---|---|
| `null` | `PDO::PARAM_NULL` |
| `true` ou `false` | `PDO::PARAM_BOOL` |
| entier | `PDO::PARAM_INT` |
| autre valeur | `PDO::PARAM_STR` |

Cela aide PDO à envoyer les valeurs avec le bon type.

### `narrowAssoc(array $row): array`

Visibilité : `private static`

Convertit une ligne PDO en tableau associatif avec des clés texte.

Exemple :

```php
[
    'id' => 1,
    'titre' => 'Bonjour',
]
```

Le nom `narrow` signifie ici "rendre le type plus précis".

