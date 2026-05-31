# `SqlOperator`

Fichier source : `src/Query/SqlOperator.php`

Namespace : `Bdvvn\Database\Query`

## Rôle de l'enum

`SqlOperator` est une enum.

Une enum est une liste fermée de valeurs possibles.

Ici, la classe liste les opérateurs SQL autorisés dans les conditions.

Le but est d'empêcher un texte dangereux ou inconnu d'entrer dans le SQL.

## Opérateurs autorisés

| Cas enum | Valeur SQL | Sens |
|---|---|---|
| `Equal` | `=` | égal à |
| `NotEqual` | `!=` | différent de |
| `NotEqualAnsi` | `<>` | différent de, écriture SQL standard |
| `LessThan` | `<` | plus petit que |
| `GreaterThan` | `>` | plus grand que |
| `LessOrEqual` | `<=` | plus petit ou égal |
| `GreaterOrEqual` | `>=` | plus grand ou égal |
| `Like` | `LIKE` | ressemble à un motif |
| `NotLike` | `NOT LIKE` | ne ressemble pas à un motif |

## Méthodes

### `forWhere(string $raw): self`

Visibilité : `public static`

Vérifie un opérateur utilisé dans `WHERE`.

La casse n'est pas importante.

Exemples acceptés :

```text
=
like
NOT LIKE
```

Si l'opérateur n'est pas autorisé, la méthode lance une exception.

### `forHaving(string $raw): self`

Visibilité : `public static`

Même logique que `forWhere()`, mais pour `HAVING`.

La différence principale est le message d'erreur.

### `forJoin(string $raw): self`

Visibilité : `public static`

Vérifie un opérateur utilisé dans une jointure.

Les jointures acceptent seulement les comparaisons :

- `=` ;
- `!=` ;
- `<>` ;
- `<` ;
- `>` ;
- `<=` ;
- `>=`.

`LIKE` et `NOT LIKE` sont refusés dans les jointures.

### `isComparison(): bool`

Visibilité : `public`

Indique si l'opérateur est une comparaison simple.

Renvoie `false` pour :

- `LIKE` ;
- `NOT LIKE`.

Renvoie `true` pour les autres opérateurs.

### `parse(string $raw, string $errorPrefix): self`

Visibilité : `private static`

Méthode interne.

Elle met l'opérateur en majuscules, puis essaie de le trouver dans l'enum.

Si elle ne le trouve pas, elle lance une exception avec le message donné.

