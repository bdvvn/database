<?php

declare(strict_types=1);

namespace Bdvvn\Database\Query;

/**
 * Whitelist normalisée des opérateurs SQL acceptés par le QueryBuilder.
 *
 * Évite trois choses : la duplication de la liste entre WHERE/HAVING/JOIN, l'inclusion
 * accidentelle d'un opérateur fantaisiste fourni par l'appelant, et la fuite de chaînes
 * arbitraires dans le SQL généré.
 */
enum SqlOperator: string
{
    case Equal = '=';
    case NotEqual = '!=';
    case NotEqualAnsi = '<>';
    case LessThan = '<';
    case GreaterThan = '>';
    case LessOrEqual = '<=';
    case GreaterOrEqual = '>=';
    case Like = 'LIKE';
    case NotLike = 'NOT LIKE';

    /**
     * Accepte tous les opérateurs supportés (comparaison + LIKE).
     */
    public static function forWhere(string $raw): self
    {
        return self::parse($raw, 'Opérateur SQL non autorisé : ');
    }

    /**
     * Idem WHERE mais avec un message d'erreur contextualisé HAVING.
     */
    public static function forHaving(string $raw): self
    {
        return self::parse($raw, 'Opérateur HAVING non autorisé : ');
    }

    /**
     * Restreint aux opérateurs de comparaison (LIKE/NOT LIKE refusés dans un ON).
     */
    public static function forJoin(string $raw): self
    {
        $operator = self::parse($raw, 'Opérateur de jointure non autorisé : ');

        if (!$operator->isComparison()) {
            throw new \InvalidArgumentException('Opérateur de jointure non autorisé : ' . substr($operator->value, 0, 32));
        }

        return $operator;
    }

    public function isComparison(): bool
    {
        return match ($this) {
            self::Like, self::NotLike => false,
            default                   => true,
        };
    }

    private static function parse(string $raw, string $errorPrefix): self
    {
        $normalized = strtoupper($raw);
        $operator = self::tryFrom($normalized);

        if ($operator === null) {
            throw new \InvalidArgumentException($errorPrefix . substr($normalized, 0, 32));
        }

        return $operator;
    }
}
