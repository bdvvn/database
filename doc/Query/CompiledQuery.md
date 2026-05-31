# `CompiledQuery`

Fichier source : `src/Query/CompiledQuery.php`

Namespace : `Bdvvn\Database\Query`

## Rôle de la classe

`CompiledQuery` est un petit objet qui contient le résultat du `Compiler`.

Il contient deux choses :

- le texte SQL final ;
- les valeurs à attacher aux `?`.

Exemple mental :

```php
new CompiledQuery(
    'SELECT * FROM `articles` WHERE `id` = ?',
    [10],
);
```

Ici :

- le SQL contient `?` ;
- `10` est la valeur qui sera envoyée à la place du `?`.

## Propriétés publiques

| Propriété | Type | Rôle |
|---|---|---|
| `$sql` | `string` | Le texte SQL généré. |
| `$bindings` | `array` | Les valeurs à attacher aux `?`. |

## Méthodes

### `__construct(string $sql, array $bindings)`

Visibilité : `public`

Crée un objet `CompiledQuery`.

Comme la classe est `readonly`, les propriétés ne changent plus après la création.

`bindings` veut dire "valeurs attachées". Voir le [glossaire](../glossaire.md).

