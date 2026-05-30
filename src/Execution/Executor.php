<?php

declare(strict_types=1);

namespace Bdvvn\Database\Execution;

/**
 * Contrat d'exécution d'une requête SQL paramétrée.
 *
 * Permet d'isoler la dépendance à PDO et d'introduire facilement des décorateurs
 * (logging, profiling, retry, etc.) sans toucher au QueryBuilder.
 */
interface Executor
{
    /**
     * @param list<mixed> $bindings
     *
     * @return array<string, mixed>|null
     */
    public function fetchOne(string $sql, array $bindings): ?array;

    /**
     * @param list<mixed> $bindings
     *
     * @return list<array<string, mixed>>
     */
    public function fetchAll(string $sql, array $bindings): array;

    /**
     * @param list<mixed> $bindings
     */
    public function fetchValue(string $sql, array $bindings): mixed;

    /**
     * @param list<mixed> $bindings
     *
     * @return int nombre de lignes affectées
     */
    public function execute(string $sql, array $bindings): int;

    public function lastInsertId(?string $sequence = null): ?string;
}
