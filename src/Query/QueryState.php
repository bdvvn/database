<?php

declare(strict_types=1);

namespace Bdvvn\Database\Query;

/**
 * Snapshot immuable de l'état d'une requête en cours de construction.
 *
 * Les fragments SQL sont déjà échappés/validés en amont par le QueryBuilder.
 * Le compilateur se contente de les assembler.
 *
 * Chaque famille de clauses transporte ses propres bindings : ainsi les
 * expressions brutes ({@see QueryBuilder::selectRaw()}, joinRaw(), groupByRaw(),
 * orderByRaw()) peuvent paramétrer leurs valeurs avec des « ? » plutôt que de les
 * interpoler. Les bindings sont restitués dans l'ordre exact des clauses SQL.
 */
final readonly class QueryState
{
    /**
     * @param list<string> $selects
     * @param list<mixed> $rawSelectBindings
     * @param list<string> $joins
     * @param list<mixed> $joinBindings
     * @param list<array{boolean: string, sql: string}> $wheres
     * @param list<mixed> $whereBindings
     * @param list<string> $groups
     * @param list<mixed> $groupBindings
     * @param list<array{boolean: string, sql: string}> $havings
     * @param list<mixed> $havingBindings
     * @param list<string> $orders
     * @param list<mixed> $orderBindings
     */
    public function __construct(
        public string $table,
        public ?string $alias = null,
        public array $selects = [],
        public array $rawSelectBindings = [],
        public array $joins = [],
        public array $joinBindings = [],
        public array $wheres = [],
        public array $whereBindings = [],
        public array $groups = [],
        public array $groupBindings = [],
        public array $havings = [],
        public array $havingBindings = [],
        public array $orders = [],
        public array $orderBindings = [],
        public ?int $limit = null,
        public ?int $offset = null,
    ) {
    }

    /**
     * @param list<string> $selects
     * @param list<mixed> $bindings
     */
    public function withSelects(array $selects, array $bindings = []): self
    {
        return new self(
            $this->table, $this->alias, $selects, $bindings, $this->joins, $this->joinBindings,
            $this->wheres, $this->whereBindings, $this->groups, $this->groupBindings,
            $this->havings, $this->havingBindings, $this->orders, $this->orderBindings,
            $this->limit, $this->offset,
        );
    }

    /**
     * @param list<string> $selects
     * @param list<mixed> $bindings
     */
    public function withAddedSelects(array $selects, array $bindings = []): self
    {
        return $this->withSelects(
            [...$this->selects, ...$selects],
            [...$this->rawSelectBindings, ...$bindings],
        );
    }

    /**
     * @param list<mixed> $bindings
     */
    public function withAddedJoin(string $joinSql, array $bindings = []): self
    {
        return new self(
            $this->table, $this->alias, $this->selects, $this->rawSelectBindings,
            [...$this->joins, $joinSql], [...$this->joinBindings, ...$bindings],
            $this->wheres, $this->whereBindings, $this->groups, $this->groupBindings,
            $this->havings, $this->havingBindings, $this->orders, $this->orderBindings,
            $this->limit, $this->offset,
        );
    }

    /**
     * @param list<mixed> $bindings
     */
    public function withAddedWhere(string $boolean, string $sql, array $bindings = []): self
    {
        return new self(
            $this->table, $this->alias, $this->selects, $this->rawSelectBindings,
            $this->joins, $this->joinBindings,
            [...$this->wheres, ['boolean' => $boolean, 'sql' => $sql]],
            [...$this->whereBindings, ...$bindings],
            $this->groups, $this->groupBindings, $this->havings, $this->havingBindings,
            $this->orders, $this->orderBindings, $this->limit, $this->offset,
        );
    }

    /**
     * @param list<string> $groups
     * @param list<mixed> $bindings
     */
    public function withAddedGroups(array $groups, array $bindings = []): self
    {
        return new self(
            $this->table, $this->alias, $this->selects, $this->rawSelectBindings,
            $this->joins, $this->joinBindings, $this->wheres, $this->whereBindings,
            [...$this->groups, ...$groups], [...$this->groupBindings, ...$bindings],
            $this->havings, $this->havingBindings, $this->orders, $this->orderBindings,
            $this->limit, $this->offset,
        );
    }

    /**
     * @param list<mixed> $bindings
     */
    public function withAddedHaving(string $boolean, string $sql, array $bindings = []): self
    {
        return new self(
            $this->table, $this->alias, $this->selects, $this->rawSelectBindings,
            $this->joins, $this->joinBindings, $this->wheres, $this->whereBindings,
            $this->groups, $this->groupBindings,
            [...$this->havings, ['boolean' => $boolean, 'sql' => $sql]],
            [...$this->havingBindings, ...$bindings],
            $this->orders, $this->orderBindings, $this->limit, $this->offset,
        );
    }

    /**
     * @param list<mixed> $bindings
     */
    public function withAddedOrder(string $order, array $bindings = []): self
    {
        return new self(
            $this->table, $this->alias, $this->selects, $this->rawSelectBindings,
            $this->joins, $this->joinBindings, $this->wheres, $this->whereBindings,
            $this->groups, $this->groupBindings, $this->havings, $this->havingBindings,
            [...$this->orders, $order], [...$this->orderBindings, ...$bindings],
            $this->limit, $this->offset,
        );
    }

    public function withLimit(?int $limit): self
    {
        return new self(
            $this->table, $this->alias, $this->selects, $this->rawSelectBindings,
            $this->joins, $this->joinBindings, $this->wheres, $this->whereBindings,
            $this->groups, $this->groupBindings, $this->havings, $this->havingBindings,
            $this->orders, $this->orderBindings, $limit, $this->offset,
        );
    }

    public function withOffset(?int $offset): self
    {
        return new self(
            $this->table, $this->alias, $this->selects, $this->rawSelectBindings,
            $this->joins, $this->joinBindings, $this->wheres, $this->whereBindings,
            $this->groups, $this->groupBindings, $this->havings, $this->havingBindings,
            $this->orders, $this->orderBindings, $this->limit, $offset,
        );
    }

    /**
     * Bindings d'une requête SELECT complète, dans l'ordre des clauses SQL :
     * SELECT … FROM … JOIN … WHERE … GROUP BY … HAVING … ORDER BY ….
     *
     * @return list<mixed>
     */
    public function selectBindings(): array
    {
        return [
            ...$this->rawSelectBindings,
            ...$this->joinBindings,
            ...$this->whereBindings,
            ...$this->groupBindings,
            ...$this->havingBindings,
            ...$this->orderBindings,
        ];
    }

    /**
     * Bindings d'une requête réduite à FROM/JOIN/WHERE (ex. COUNT(*) simple).
     *
     * @return list<mixed>
     */
    public function filteringBindings(): array
    {
        return [...$this->joinBindings, ...$this->whereBindings];
    }

    /**
     * Bindings jusqu'à HAVING inclus, sans SELECT ni ORDER BY (sous-requête COUNT, EXISTS).
     *
     * @return list<mixed>
     */
    public function groupedBindings(): array
    {
        return [
            ...$this->joinBindings,
            ...$this->whereBindings,
            ...$this->groupBindings,
            ...$this->havingBindings,
        ];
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
