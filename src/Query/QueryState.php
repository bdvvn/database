<?php

declare(strict_types=1);

namespace Bdvvn\Database\Query;

/**
 * Snapshot immuable de l'état d'une requête en cours de construction.
 *
 * Les fragments SQL sont déjà échappés/validés en amont par le QueryBuilder.
 * Le compilateur se contente de les assembler.
 */
final readonly class QueryState
{
    /**
     * @param list<string> $selects
     * @param list<string> $joins
     * @param list<array{boolean: string, sql: string}> $wheres
     * @param list<mixed> $whereBindings
     * @param list<string> $groups
     * @param list<array{boolean: string, sql: string}> $havings
     * @param list<mixed> $havingBindings
     * @param list<string> $orders
     */
    public function __construct(
        public string $table,
        public ?string $alias = null,
        public array $selects = [],
        public array $joins = [],
        public array $wheres = [],
        public array $whereBindings = [],
        public array $groups = [],
        public array $havings = [],
        public array $havingBindings = [],
        public array $orders = [],
        public ?int $limit = null,
        public ?int $offset = null,
    ) {
    }

    /**
     * @param list<string> $selects
     */
    public function withSelects(array $selects): self
    {
        return new self(
            $this->table, $this->alias, $selects, $this->joins, $this->wheres, $this->whereBindings,
            $this->groups, $this->havings, $this->havingBindings, $this->orders,
            $this->limit, $this->offset,
        );
    }

    /**
     * @param list<string> $selects
     */
    public function withAddedSelects(array $selects): self
    {
        return $this->withSelects([...$this->selects, ...$selects]);
    }

    public function withAddedJoin(string $joinSql): self
    {
        return new self(
            $this->table, $this->alias, $this->selects, [...$this->joins, $joinSql],
            $this->wheres, $this->whereBindings,
            $this->groups, $this->havings, $this->havingBindings, $this->orders,
            $this->limit, $this->offset,
        );
    }

    /**
     * @param list<mixed> $bindings
     */
    public function withAddedWhere(string $boolean, string $sql, array $bindings = []): self
    {
        return new self(
            $this->table, $this->alias, $this->selects, $this->joins,
            [...$this->wheres, ['boolean' => $boolean, 'sql' => $sql]],
            [...$this->whereBindings, ...$bindings],
            $this->groups, $this->havings, $this->havingBindings, $this->orders,
            $this->limit, $this->offset,
        );
    }

    /**
     * @param list<string> $groups
     */
    public function withAddedGroups(array $groups): self
    {
        return new self(
            $this->table, $this->alias, $this->selects, $this->joins, $this->wheres, $this->whereBindings,
            [...$this->groups, ...$groups],
            $this->havings, $this->havingBindings, $this->orders,
            $this->limit, $this->offset,
        );
    }

    /**
     * @param list<mixed> $bindings
     */
    public function withAddedHaving(string $boolean, string $sql, array $bindings = []): self
    {
        return new self(
            $this->table, $this->alias, $this->selects, $this->joins, $this->wheres, $this->whereBindings,
            $this->groups,
            [...$this->havings, ['boolean' => $boolean, 'sql' => $sql]],
            [...$this->havingBindings, ...$bindings],
            $this->orders, $this->limit, $this->offset,
        );
    }

    public function withAddedOrder(string $order): self
    {
        return new self(
            $this->table, $this->alias, $this->selects, $this->joins, $this->wheres, $this->whereBindings,
            $this->groups, $this->havings, $this->havingBindings,
            [...$this->orders, $order],
            $this->limit, $this->offset,
        );
    }

    public function withLimit(?int $limit): self
    {
        return new self(
            $this->table, $this->alias, $this->selects, $this->joins, $this->wheres, $this->whereBindings,
            $this->groups, $this->havings, $this->havingBindings, $this->orders,
            $limit, $this->offset,
        );
    }

    public function withOffset(?int $offset): self
    {
        return new self(
            $this->table, $this->alias, $this->selects, $this->joins, $this->wheres, $this->whereBindings,
            $this->groups, $this->havings, $this->havingBindings, $this->orders,
            $this->limit, $offset,
        );
    }

    /**
     * @return list<mixed>
     */
    public function selectBindings(): array
    {
        return [...$this->whereBindings, ...$this->havingBindings];
    }

    /**
     * Vrai si seules des clauses WHERE sont présentes (au sens : pas de JOIN/GROUP/HAVING/ORDER/LIMIT/OFFSET).
     *
     * Utilisé pour autoriser UPDATE/DELETE : on accepte un WHERE (ou pas), mais on refuse
     * toute clause que ces DML standards ne supportent pas universellement.
     */
    public function isPlainConditional(): bool
    {
        return $this->joins === []
            && $this->groups === []
            && $this->havings === []
            && $this->orders === []
            && $this->limit === null
            && $this->offset === null;
    }
}
