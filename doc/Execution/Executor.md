# `Executor`

Fichier source : `src/Execution/Executor.php`

Namespace : `Bdvvn\Database\Execution`

## Rôle de l'interface

`Executor` est une interface.

Une interface est un contrat : elle dit quelles méthodes une classe doit avoir.

Ici, le contrat dit : "un exécuteur de requêtes SQL doit savoir lire une ligne, lire plusieurs lignes, lire une valeur, exécuter une écriture et renvoyer le dernier identifiant inséré".

La classe concrète fournie par la librairie est `PdoExecutor`.

## Pourquoi utiliser une interface ?

Cela permet de remplacer l'exécuteur facilement.

Exemples :

- un exécuteur qui écrit les requêtes dans un fichier de log ;
- un exécuteur de test qui ne parle pas à une vraie base ;
- un exécuteur qui mesure le temps des requêtes.

## Méthodes

### `fetchOne(string $sql, array $bindings): ?array`

Visibilité : `public`

Exécute une requête de lecture et renvoie une seule ligne.

Si aucune ligne n'existe, renvoie `null`.

`$bindings` contient les valeurs à attacher aux `?`.

### `fetchAll(string $sql, array $bindings): array`

Visibilité : `public`

Exécute une requête de lecture et renvoie toutes les lignes.

Le résultat est une liste de tableaux associatifs.

### `fetchValue(string $sql, array $bindings): mixed`

Visibilité : `public`

Exécute une requête et renvoie une seule valeur.

Exemple : le résultat d'un `COUNT(*)`.

`mixed` veut dire que le type peut varier.

### `execute(string $sql, array $bindings): int`

Visibilité : `public`

Exécute une requête qui modifie les données.

Exemples :

- `INSERT` ;
- `UPDATE` ;
- `DELETE`.

Renvoie le nombre de lignes affectées.

### `lastInsertId(?string $sequence = null): ?string`

Visibilité : `public`

Renvoie l'identifiant de la dernière ligne insérée.

`$sequence` est utile surtout pour PostgreSQL.

Si aucun identifiant n'est disponible, renvoie `null`.

