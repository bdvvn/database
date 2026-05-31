# Documentation débutant de `bdvvn/database`

Cette documentation explique toutes les classes et toutes les méthodes du dossier `src`.

Elle est écrite pour une personne qui débute en PHP. Quand un mot anglais est utilisé, il est expliqué dans le [glossaire](glossaire.md).

## But de la librairie

Cette librairie sert à parler avec une base de données SQL depuis PHP.

Elle aide à faire ces actions :

- se connecter à MySQL, MariaDB, PostgreSQL ou SQLite ;
- construire une requête SQL sans écrire toute la chaîne SQL à la main ;
- protéger les valeurs avec des `?`, appelés paramètres ou `bindings` ;
- exécuter la requête avec PDO ;
- récupérer une ligne, plusieurs lignes, un nombre, ou modifier des lignes.

## Idée générale

Le chemin habituel est celui-ci :

```php
use Bdvvn\Database\Connection;

$db = Connection::sqlite(':memory:');

$articles = $db->from('articles')
    ->where('publie', '=', true)
    ->orderBy('id', 'DESC')
    ->findAll();
```

Ce code veut dire :

1. `Connection::sqlite()` crée une connexion à une base SQLite.
2. `$db->from('articles')` prépare une requête sur la table `articles`.
3. `where()` ajoute une condition.
4. `orderBy()` ajoute un tri.
5. `findAll()` exécute la requête et renvoie toutes les lignes trouvées.

## Parcours conseillé

Lis les fichiers dans cet ordre :

1. [Glossaire](glossaire.md) : les mots importants.
2. [Analyse générale](analyse.md) : comment la librairie est organisée.
3. [Connection](Connection.md) : comment on démarre.
4. [QueryBuilder](QueryBuilder.md) : comment on construit une requête.
5. [QueryState](Query/QueryState.md) : où la requête est stockée pendant sa construction.
6. [Compiler](Query/Compiler.md) : comment la requête devient du SQL.
7. [Executor](Execution/Executor.md) et [PdoExecutor](Execution/PdoExecutor.md) : comment le SQL est lancé.
8. Les adaptateurs SQL : comment chaque base de données écrit ses petites différences.

## Toutes les classes documentées

### Racine

- [Analyse générale](analyse.md)
- [Connection](Connection.md)
- [QueryBuilder](QueryBuilder.md)

### Dossier `src/Query`

- [CompiledQuery](Query/CompiledQuery.md)
- [Compiler](Query/Compiler.md)
- [IdentifierValidator](Query/IdentifierValidator.md)
- [QueryState](Query/QueryState.md)
- [SqlOperator](Query/SqlOperator.md)

### Dossier `src/Execution`

- [Executor](Execution/Executor.md)
- [PdoExecutor](Execution/PdoExecutor.md)

### Dossier `src/Adapter`

- [SqlAdapter](Adapter/SqlAdapter.md)
- [AbstractSqlAdapter](Adapter/AbstractSqlAdapter.md)
- [MySqlAdapter](Adapter/MySqlAdapter.md)
- [PostgreSqlAdapter](Adapter/PostgreSqlAdapter.md)
- [SqliteAdapter](Adapter/SqliteAdapter.md)
- [PdoAdapterFactory](Adapter/PdoAdapterFactory.md)

## Carte mentale simple

```text
Connection
  crée un QueryBuilder

QueryBuilder
  reçoit tes appels : select(), where(), findAll(), insert(), etc.
  valide les noms avec IdentifierValidator
  valide les opérateurs avec SqlOperator
  garde les informations dans QueryState

QueryState
  stocke la table, les colonnes, les WHERE, les JOIN, les valeurs, etc.

Compiler
  transforme QueryState en texte SQL + valeurs à attacher

CompiledQuery
  contient le SQL final et les valeurs

Executor / PdoExecutor
  prépare la requête avec PDO
  attache les valeurs
  exécute
  renvoie le résultat

SqlAdapter
  connaît les différences entre MySQL, PostgreSQL et SQLite
```

## Point très important : les valeurs et les noms

En SQL, il y a deux choses différentes :

- une valeur, par exemple `42`, `'admin@example.com'`, `true` ;
- un nom, par exemple `users`, `users.email`, `articles.id`.

Les valeurs sont envoyées avec des `?`.

Exemple :

```sql
WHERE `email` = ?
```

Le `?` reçoit ensuite la vraie valeur.

Les noms ne peuvent pas être envoyés avec des `?`. La librairie les vérifie donc avec `IdentifierValidator`, puis les protège avec des caractères spéciaux comme `` ` `` ou `"`.

C'est une grande partie de la sécurité de cette librairie.
