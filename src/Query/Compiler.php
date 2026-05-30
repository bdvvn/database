<?php

declare(strict_types=1);

namespace Bdvvn\Database\Query;

use Bdvvn\Database\Adapter\SqlAdapter;

/**
 * Transforme un QueryState (et les données pour les DML) en SQL paramétré.
 *
 * Le compilateur est pur : il ne dépend que du dialecte (SqlAdapter), n'a aucun
 * effet de bord et peut donc être testé sans PDO ni base de données.
 */
final readonly class Compiler
{
    public function __construct(
        private SqlAdapter $adapter,
    ) {
    }

    public function compileSelect(QueryState $state, ?int $forceLimit = null): CompiledQuery
    {
        $cols = $state->selects === [] ? '*' : implode(', ', $state->selects);

        $sql = 'SELECT ' . $cols . ' FROM ' . $this->fromClause($state)
            . $this->buildJoins($state)
            . $this->buildWheres($state)
            . $this->buildGroups($state)
            . $this->buildHavings($state)
            . $this->buildOrders($state)
            . $this->adapter->limitOffset($forceLimit ?? $state->limit, $state->offset);

        return new CompiledQuery($sql, $state->selectBindings());
    }

    public function compileCount(QueryState $state): CompiledQuery
    {
        if ($state->groups === [] && $state->havings === []) {
            $sql = 'SELECT COUNT(*) FROM ' . $this->fromClause($state)
                . $this->buildJoins($state)
                . $this->buildWheres($state);

            return new CompiledQuery($sql, $state->filteringBindings());
        }

        $inner = 'SELECT 1 FROM ' . $this->fromClause($state)
            . $this->buildJoins($state)
            . $this->buildWheres($state)
            . $this->buildGroups($state)
            . $this->buildHavings($state);

        return new CompiledQuery(
            'SELECT COUNT(*) FROM (' . $inner . ') AS _count_sub',
            $state->groupedBindings(),
        );
    }

    public function compileExists(QueryState $state): CompiledQuery
    {
        $sql = 'SELECT 1 FROM ' . $this->fromClause($state)
            . $this->buildJoins($state)
            . $this->buildWheres($state)
            . $this->buildGroups($state)
            . $this->buildHavings($state)
            . $this->adapter->limitOffset(1, $state->offset);

        return new CompiledQuery($sql, $state->groupedBindings());
    }

    /**
     * @param array<string, mixed> $data
     */
    public function compileInsert(QueryState $state, array $data): CompiledQuery
    {
        $cols = implode(', ', array_map(
            $this->adapter->quoteIdentifier(...),
            array_keys($data),
        ));
        $places = implode(', ', array_fill(0, count($data), '?'));

        $sql = 'INSERT INTO ' . $this->quoteQualified($state->table)
            . ' (' . $cols . ') VALUES (' . $places . ')';

        return new CompiledQuery($sql, array_values($data));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function compileUpdate(QueryState $state, array $data): CompiledQuery
    {
        $sets = implode(', ', array_map(
            fn (string $c): string => $this->adapter->quoteIdentifier($c) . ' = ?',
            array_keys($data),
        ));

        $sql = 'UPDATE ' . $this->quoteQualified($state->table)
            . ' SET ' . $sets
            . $this->buildWheres($state);

        return new CompiledQuery(
            $sql,
            [...array_values($data), ...$state->whereBindings],
        );
    }

    public function compileDelete(QueryState $state): CompiledQuery
    {
        $sql = 'DELETE FROM ' . $this->quoteQualified($state->table)
            . $this->buildWheres($state);

        return new CompiledQuery($sql, $state->whereBindings);
    }

    /**
     * Quote un identifiant éventuellement qualifié (ex. "schema.table.col").
     */
    public function quoteQualified(string $name): string
    {
        $parts = explode('.', $name);

        return implode('.', array_map($this->adapter->quoteIdentifier(...), $parts));
    }

    /**
     * Cible du FROM : table quotée, suivie de « AS alias » si un alias est défini.
     */
    private function fromClause(QueryState $state): string
    {
        $from = $this->quoteQualified($state->table);

        if ($state->alias !== null) {
            $from .= ' AS ' . $this->adapter->quoteIdentifier($state->alias);
        }

        return $from;
    }

    private function buildJoins(QueryState $state): string
    {
        return $state->joins !== [] ? ' ' . implode(' ', $state->joins) : '';
    }

    private function buildWheres(QueryState $state): string
    {
        return $this->buildClauseList($state->wheres, 'WHERE');
    }

    private function buildGroups(QueryState $state): string
    {
        return $state->groups !== [] ? ' GROUP BY ' . implode(', ', $state->groups) : '';
    }

    private function buildHavings(QueryState $state): string
    {
        return $this->buildClauseList($state->havings, 'HAVING');
    }

    private function buildOrders(QueryState $state): string
    {
        return $state->orders !== [] ? ' ORDER BY ' . implode(', ', $state->orders) : '';
    }

    /**
     * @param list<array{boolean: string, sql: string}> $clauses
     */
    private function buildClauseList(array $clauses, string $keyword): string
    {
        if ($clauses === []) {
            return '';
        }

        $parts = [];
        foreach ($clauses as $i => $c) {
            $parts[] = ($i === 0 ? '' : $c['boolean'] . ' ') . $c['sql'];
        }

        return ' ' . $keyword . ' ' . implode(' ', $parts);
    }
}
