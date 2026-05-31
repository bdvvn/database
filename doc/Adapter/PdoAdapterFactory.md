# `PdoAdapterFactory`

Fichier source : `src/Adapter/PdoAdapterFactory.php`

Namespace : `Bdvvn\Database\Adapter`

## Rôle de la classe

`PdoAdapterFactory` choisit le bon adaptateur SQL à partir d'un objet PDO.

`Factory` veut dire "fabrique".

Une fabrique est une classe qui crée ou choisit des objets.

Ici, elle regarde le driver PDO.

Exemples :

- driver `mysql` : `MySqlAdapter` ;
- driver `pgsql` : `PostgreSqlAdapter` ;
- driver `sqlite` : `SqliteAdapter`.

## Méthodes

### `__construct()`

Visibilité : `private`

Le constructeur est privé.

Cela veut dire qu'on ne peut pas faire :

```php
new PdoAdapterFactory();
```

Cette classe ne sert qu'avec sa méthode statique `fromPdo()`.

### `fromPdo(\PDO $pdo): SqlAdapter`

Visibilité : `public static`

Lit le nom du driver PDO avec :

```php
$pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)
```

Puis elle renvoie l'adaptateur correspondant.

Si le driver n'est pas une chaîne, elle lance une exception.

Si le driver n'est pas supporté, elle lance aussi une exception.

Drivers supportés :

- `mysql` ;
- `pgsql` ;
- `sqlite`.

