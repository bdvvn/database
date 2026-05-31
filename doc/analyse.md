# Analyse générale de la librairie

Cette librairie est une petite couche au-dessus de PDO.

Elle ne remplace pas SQL. Elle aide surtout à écrire du SQL de façon plus sûre et plus lisible.

## Ce que la librairie fait bien

### 1. Elle sépare les rôles

Chaque classe a un travail clair :

| Classe | Travail |
|---|---|
| `Connection` | Crée la connexion et fournit un point d'entrée. |
| `QueryBuilder` | Reçoit les appels du développeur : `where()`, `insert()`, `findAll()`, etc. |
| `QueryState` | Stocke l'état de la requête. |
| `Compiler` | Transforme l'état en SQL. |
| `Executor` | Définit comment exécuter une requête. |
| `PdoExecutor` | Exécute vraiment avec PDO. |
| `SqlAdapter` | Gère les différences entre MySQL, PostgreSQL et SQLite. |
| `IdentifierValidator` | Vérifie les noms de tables et de colonnes. |
| `SqlOperator` | Limite les opérateurs SQL autorisés. |

Cette séparation rend le code plus facile à lire et à tester.

### 2. Elle protège les valeurs

Les valeurs ne sont pas collées directement dans le SQL.

Au lieu de faire :

```sql
WHERE email = 'valeur écrite directement'
```

la librairie fait :

```sql
WHERE `email` = ?
```

Puis elle envoie la valeur à part.

C'est le principe des requêtes préparées.

### 3. Elle protège les noms

Les noms de tables et de colonnes sont vérifiés.

Exemple accepté :

```text
articles.titre
```

Exemple refusé :

```text
articles; DROP TABLE users
```

Cela limite les risques d'injection SQL sur les identifiants.

### 4. Elle évite certaines erreurs dangereuses

`update()` et `delete()` refusent de tourner sans `WHERE`, sauf si tu confirmes avec `allowEmptyWhere: true`.

Cela évite de modifier ou supprimer toute une table par accident.

## Ce que la librairie ne fait pas

### Ce n'est pas un ORM

Un ORM transforme souvent les tables SQL en objets PHP complets.

Cette librairie ne fait pas cela.

Elle renvoie surtout des tableaux PHP.

### Elle ne devine pas les relations

Il faut écrire les jointures toi-même avec `join()`, `leftJoin()`, etc.

### Elle ne valide pas tout le SQL brut

Les méthodes qui finissent par `Raw` insèrent du SQL écrit à la main.

Exemples :

- `selectRaw()` ;
- `whereRaw()` ;
- `joinRaw()` ;
- `groupByRaw()` ;
- `havingRaw()` ;
- `orderByRaw()`.

Ces méthodes sont utiles, mais elles demandent plus d'attention.

Règle simple : dans du SQL brut, mets les valeurs dans des `?`, jamais directement dans la chaîne.

Bon exemple :

```php
->whereRaw('LENGTH(titre) > ?', [10])
```

Mauvais exemple :

```php
->whereRaw('LENGTH(titre) > ' . $_GET['taille'])
```

## Flux complet d'une requête

Exemple :

```php
$db->from('articles')
    ->where('publie', '=', true)
    ->limit(10)
    ->findAll();
```

Voici ce qui se passe :

1. `Connection::from('articles')` crée un `QueryBuilder`.
2. `where()` vérifie le nom `publie` et l'opérateur `=`.
3. `where()` ajoute la condition dans un nouveau `QueryState`.
4. `limit(10)` ajoute la limite dans un nouveau `QueryState`.
5. `findAll()` demande au `Compiler` de créer le SQL.
6. Le `Compiler` produit par exemple :

```sql
SELECT * FROM `articles` WHERE `publie` = ? LIMIT 10
```

7. Le binding est :

```php
[true]
```

8. `PdoExecutor` prépare la requête avec PDO.
9. `PdoExecutor` attache `true` au `?`.
10. PDO exécute la requête.
11. La méthode renvoie les lignes sous forme de tableaux PHP.

## Résumé en une phrase

Cette librairie est un constructeur de requêtes SQL simple, sécurisé sur les valeurs et les noms, sans magie d'ORM.

