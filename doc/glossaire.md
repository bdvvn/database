# Glossaire simple

Ce fichier explique les mots techniques utilisés dans la documentation.

## Mots PHP

| Mot | Explication simple |
|---|---|
| Classe | Plan de fabrication d'un objet. Exemple : `Connection` décrit une connexion à une base. |
| Objet | Version réelle d'une classe, créée en mémoire. Exemple : `$db = new Connection(...)`. |
| Méthode | Fonction qui appartient à une classe. Exemple : `$db->from('articles')`. |
| Propriété | Variable qui appartient à une classe. |
| Constructeur | Méthode spéciale `__construct()`, appelée quand on crée un objet avec `new`. |
| `public` | Méthode accessible depuis l'extérieur de la classe. |
| `private` | Méthode accessible seulement dans la même classe. |
| `protected` | Méthode accessible dans la classe et dans ses classes enfants. |
| `static` | Méthode appelée sur la classe, pas sur un objet. Exemple : `Connection::sqlite(...)`. |
| `final` | On ne peut pas créer une classe enfant à partir de cette classe. |
| `readonly` | Les propriétés ne changent pas après la construction de l'objet. |
| Interface | Contrat qui dit quelles méthodes une classe doit avoir. |
| Classe abstraite | Classe incomplète qui sert de base à d'autres classes. |
| Enum | Liste fermée de valeurs possibles. Ici, `SqlOperator` liste les opérateurs SQL autorisés. |
| Namespace | Espace de nom. Il évite les collisions entre classes qui ont le même nom. |
| `mixed` | Type PHP qui veut dire : n'importe quel type de valeur. |
| `null` | Absence de valeur. |
| `bool` | Valeur vraie ou fausse : `true` ou `false`. |
| `int` | Nombre entier. |

## Mots SQL et base de données

| Mot | Explication simple |
|---|---|
| SQL | Langage utilisé pour demander des choses à une base de données. |
| Requête | Ordre envoyé à la base. Exemple : "donne-moi tous les articles publiés". |
| Table | Sorte de tableau dans la base de données. |
| Colonne | Champ d'une table. Exemple : `email`, `titre`, `id`. |
| Ligne | Enregistrement d'une table. |
| `SELECT` | Requête pour lire des données. |
| `INSERT` | Requête pour ajouter une ligne. |
| `UPDATE` | Requête pour modifier des lignes. |
| `DELETE` | Requête pour supprimer des lignes. |
| `WHERE` | Partie d'une requête qui filtre les lignes. |
| `JOIN` | Jointure. Sert à relier plusieurs tables. |
| `GROUP BY` | Regroupe plusieurs lignes ensemble. Utile avec `COUNT`, `SUM`, etc. |
| `HAVING` | Filtre après un `GROUP BY`. |
| `ORDER BY` | Trie les résultats. |
| `LIMIT` | Limite le nombre de lignes renvoyées. |
| `OFFSET` | Ignore un certain nombre de lignes avant de commencer à renvoyer le résultat. |
| Alias | Petit nom temporaire donné à une table. Exemple : `articles AS a`. |
| Transaction | Groupe d'actions SQL validées ensemble ou annulées ensemble. |
| `COMMIT` | Valide une transaction. |
| `ROLLBACK` | Annule une transaction. |

## Mots anglais utilisés dans le code

| Mot | Traduction ou explication |
|---|---|
| Query | Requête. |
| Builder | Constructeur. |
| Query builder | Constructeur de requête. Objet qui aide à construire une requête SQL étape par étape. |
| State | État. Ici, l'état actuel d'une requête en construction. |
| Compiler | Compilateur. Ici, objet qui transforme l'état d'une requête en texte SQL. |
| Executor | Exécutant. Objet qui lance vraiment la requête SQL. |
| Adapter | Adaptateur. Objet qui connaît les différences entre plusieurs bases SQL. |
| Binding | Valeur attachée à un `?` dans une requête SQL préparée. |
| Placeholder | Le `?` dans le SQL. Il garde la place d'une vraie valeur. |
| Driver | Module PDO qui sait parler à une base précise, par exemple `mysql` ou `sqlite`. |
| Dialecte | Variante de SQL utilisée par une base. MySQL, PostgreSQL et SQLite ont de petites différences. |
| DSN | Chaîne de connexion PDO. Elle indique où est la base et comment s'y connecter. |
| Callback | Fonction donnée en argument à une autre fonction. |
| Immutable / immuable | Qui ne change pas. Une méthode renvoie une copie modifiée au lieu de modifier l'objet actuel. |
| Clone | Copie d'un objet. |
| Snapshot | Photo de l'état à un moment donné. |
| DML | Famille des requêtes qui modifient les données : `INSERT`, `UPDATE`, `DELETE`. |
| Raw | Brut. Le SQL est écrit directement par toi, sans validation complète par la librairie. |

