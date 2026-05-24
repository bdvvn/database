<?php

declare(strict_types=1);

namespace Bdvvn\Database;

use Bdvvn\Database\Adapter\PdoAdapterFactory;
use Bdvvn\Database\Adapter\SqlAdapter;

final class QueryBuilder
{
    private const array WHERE_OPERATORS = ['=', '!=', '<>', '<', '>', '<=', '>=', 'LIKE', 'NOT LIKE'];

    private const array JOIN_OPERATORS = ['=', '!=', '<>', '<', '>', '<=', '>='];

    /**
     * @var list<string>
     */
    private array $selects = [];

    /**
     * @var list<string>
     */
    private array $joins = [];

    /**
     * @var list<array{boolean: string, sql: string}>
     */
    private array $wheres = [];

    /**
     * @var list<mixed>
     */
    private array $whereBindings = [];

    /**
     * @var list<string>
     */
    private array $groups = [];

    /**
     * @var list<array{boolean: string, sql: string}>
     */
    private array $havings = [];

    /**
     * @var list<mixed>
     */
    private array $havingBindings = [];

    /**
     * @var list<string>
     */
    private array $orders = [];

    private ?int $limit = null;
    private ?int $offset = null;

    private readonly SqlAdapter $adapter;

    public function __construct(
        private readonly \PDO $pdo,
        private readonly string $table,
        ?SqlAdapter $adapter = null,
    ) {
        $this->assertIdentifier($table);
        $this->adapter = $adapter ?? PdoAdapterFactory::fromPdo($pdo);
    }

    public function select(string ...$columns): static
    {
        foreach ($columns as $col) {
            $this->assertIdentifier($col);
        }

        $clone = clone $this;

        $clone->selects = array_values(array_map($this->quoteIdentifier(...), $columns));

        return $clone;
    }

    public function selectRaw(string $expression): static
    {
        $clone = clone $this;
        $clone->selects[] = $expression;

        return $clone;
    }

    public function addSelect(string ...$columns): static
    {
        foreach ($columns as $col) {
            $this->assertIdentifier($col);
        }

        $clone = clone $this;
        foreach ($columns as $col) {
            $clone->selects[] = $this->quoteIdentifier($col);
        }

        return $clone;
    }

    public function join(string $table, string $first, string $operator, string $second): static
    {
        return $this->addJoin('INNER', $table, $first, $operator, $second);
    }

    public function leftJoin(string $table, string $first, string $operator, string $second): static
    {
        return $this->addJoin('LEFT', $table, $first, $operator, $second);
    }

    public function rightJoin(string $table, string $first, string $operator, string $second): static
    {
        return $this->addJoin('RIGHT', $table, $first, $operator, $second);
    }

    public function crossJoin(string $table): static
    {
        $this->assertIdentifier($table);

        $clone = clone $this;
        $clone->joins[] = 'CROSS JOIN ' . $this->quoteIdentifier($table);

        return $clone;
    }

    public function joinRaw(string $sql): static
    {
        $clone = clone $this;
        $clone->joins[] = $sql;

        return $clone;
    }

    private function addJoin(
        string $type,
        string $table,
        string $first,
        string $operator,
        string $second,
    ): static {
        $this->assertIdentifier($table);
        $this->assertIdentifier($first);
        $this->assertIdentifier($second);

        $operator = strtoupper($operator);
        if (!in_array($operator, self::JOIN_OPERATORS, true)) {
            throw new \InvalidArgumentException('Opérateur de jointure non autorisé : ' . substr($operator, 0, 32));
        }

        $clone = clone $this;

        $clone->joins[] = sprintf(
            '%s JOIN %s ON %s %s %s',
            $type,
            $this->quoteIdentifier($table),
            $this->quoteIdentifier($first),
            $operator,
            $this->quoteIdentifier($second),
        );

        return $clone;
    }

    public function where(string $column, string $operator, mixed $value): static
    {
        return $this->addWhere('AND', $column, $operator, $value);
    }

    public function orWhere(string $column, string $operator, mixed $value): static
    {
        return $this->addWhere('OR', $column, $operator, $value);
    }

    public function whereNull(string $column): static
    {
        return $this->addWhereNull('AND', $column, 'IS NULL');
    }

    public function whereNotNull(string $column): static
    {
        return $this->addWhereNull('AND', $column, 'IS NOT NULL');
    }

    public function orWhereNull(string $column): static
    {
        return $this->addWhereNull('OR', $column, 'IS NULL');
    }

    public function orWhereNotNull(string $column): static
    {
        return $this->addWhereNull('OR', $column, 'IS NOT NULL');
    }

    /**
     * @param array<mixed> $values
     */
    public function whereIn(string $column, array $values): static
    {
        return $this->addWhereIn('AND', $column, $values, 'IN');
    }

    /**
     * @param array<mixed> $values
     */
    public function whereNotIn(string $column, array $values): static
    {
        return $this->addWhereIn('AND', $column, $values, 'NOT IN');
    }

    /**
     * @param array<mixed> $values
     */
    public function orWhereIn(string $column, array $values): static
    {
        return $this->addWhereIn('OR', $column, $values, 'IN');
    }

    /**
     * @param array<mixed> $values
     */
    public function orWhereNotIn(string $column, array $values): static
    {
        return $this->addWhereIn('OR', $column, $values, 'NOT IN');
    }

    public function whereBetween(string $column, mixed $min, mixed $max): static
    {
        return $this->addWhereBetween('AND', $column, 'BETWEEN', $min, $max);
    }

    public function whereNotBetween(string $column, mixed $min, mixed $max): static
    {
        return $this->addWhereBetween('AND', $column, 'NOT BETWEEN', $min, $max);
    }

    public function orWhereBetween(string $column, mixed $min, mixed $max): static
    {
        return $this->addWhereBetween('OR', $column, 'BETWEEN', $min, $max);
    }

    public function orWhereNotBetween(string $column, mixed $min, mixed $max): static
    {
        return $this->addWhereBetween('OR', $column, 'NOT BETWEEN', $min, $max);
    }

    /**
     * @param array<mixed> $bindings
     */
    public function whereRaw(string $sql, array $bindings = []): static
    {
        return $this->addWhereRaw('AND', $sql, $bindings);
    }

    /**
     * @param array<mixed> $bindings
     */
    public function orWhereRaw(string $sql, array $bindings = []): static
    {
        return $this->addWhereRaw('OR', $sql, $bindings);
    }

    private function addWhere(string $boolean, string $column, string $operator, mixed $value): static
    {
        $this->assertIdentifier($column);
        $operator = strtoupper($operator);

        if (!in_array($operator, self::WHERE_OPERATORS, true)) {
            throw new \InvalidArgumentException('Opérateur SQL non autorisé : ' . substr($operator, 0, 32));
        }

        if ($value === null) {
            throw new \InvalidArgumentException("where('$column', '$operator', null) ne correspond jamais en SQL — utiliser whereNull()/whereNotNull().");
        }

        $clone = clone $this;
        $clone->wheres[] = ['boolean' => $boolean, 'sql' => $this->quoteIdentifier($column) . ' ' . $operator . ' ?'];
        $clone->whereBindings[] = $value;

        return $clone;
    }

    private function addWhereNull(string $boolean, string $column, string $nullOp): static
    {
        $this->assertIdentifier($column);

        $clone = clone $this;
        $clone->wheres[] = ['boolean' => $boolean, 'sql' => $this->quoteIdentifier($column) . ' ' . $nullOp];

        return $clone;
    }

    /**
     * @param array<mixed> $values
     */
    private function addWhereIn(string $boolean, string $column, array $values, string $inOp): static
    {
        $this->assertIdentifier($column);

        if ($values === []) {
            return $this->addWhereRaw($boolean, $inOp === 'IN' ? '1 = 0' : '1 = 1', []);
        }

        $placeholders = implode(', ', array_fill(0, count($values), '?'));

        $clone = clone $this;
        $clone->wheres[] = ['boolean' => $boolean, 'sql' => $this->quoteIdentifier($column) . ' ' . $inOp . ' (' . $placeholders . ')'];
        foreach ($values as $v) {
            $clone->whereBindings[] = $v;
        }

        return $clone;
    }

    private function addWhereBetween(string $boolean, string $column, string $betweenOp, mixed $min, mixed $max): static
    {
        $this->assertIdentifier($column);

        $clone = clone $this;
        $clone->wheres[] = ['boolean' => $boolean, 'sql' => $this->quoteIdentifier($column) . ' ' . $betweenOp . ' ? AND ?'];
        $clone->whereBindings[] = $min;
        $clone->whereBindings[] = $max;

        return $clone;
    }

    /**
     * @param array<mixed> $bindings
     */
    private function addWhereRaw(string $boolean, string $sql, array $bindings): static
    {
        $clone = clone $this;
        $clone->wheres[] = ['boolean' => $boolean, 'sql' => $sql];
        foreach ($bindings as $b) {
            $clone->whereBindings[] = $b;
        }

        return $clone;
    }

    public function groupBy(string ...$columns): static
    {
        foreach ($columns as $col) {
            $this->assertIdentifier($col);
        }

        $clone = clone $this;
        foreach ($columns as $col) {
            $clone->groups[] = $this->quoteIdentifier($col);
        }

        return $clone;
    }

    public function groupByRaw(string $expression): static
    {
        $clone = clone $this;
        $clone->groups[] = $expression;

        return $clone;
    }

    public function having(string $column, string $operator, mixed $value): static
    {
        return $this->addHaving('AND', $column, $operator, $value);
    }

    public function orHaving(string $column, string $operator, mixed $value): static
    {
        return $this->addHaving('OR', $column, $operator, $value);
    }

    /**
     * @param array<mixed> $bindings
     */
    public function havingRaw(string $sql, array $bindings = []): static
    {
        $clone = clone $this;
        $clone->havings[] = ['boolean' => 'AND', 'sql' => $sql];
        foreach ($bindings as $b) {
            $clone->havingBindings[] = $b;
        }

        return $clone;
    }

    private function addHaving(string $boolean, string $column, string $operator, mixed $value): static
    {
        $this->assertIdentifier($column);
        $operator = strtoupper($operator);

        if (!in_array($operator, self::WHERE_OPERATORS, true)) {
            throw new \InvalidArgumentException('Opérateur HAVING non autorisé : ' . substr($operator, 0, 32));
        }

        if ($value === null) {
            throw new \InvalidArgumentException("having('$column', '$operator', null) ne correspond jamais en SQL — utiliser havingRaw() avec IS NULL/IS NOT NULL.");
        }

        $clone = clone $this;
        $clone->havings[] = ['boolean' => $boolean, 'sql' => $this->quoteIdentifier($column) . ' ' . $operator . ' ?'];
        $clone->havingBindings[] = $value;

        return $clone;
    }

    public function orderBy(string $column, string $direction = 'ASC'): static
    {
        $this->assertIdentifier($column);

        $direction = strtoupper($direction);
        if ($direction !== 'ASC' && $direction !== 'DESC') {
            throw new \InvalidArgumentException('orderBy() direction doit être ASC ou DESC, reçu : ' . substr($direction, 0, 16));
        }

        $clone = clone $this;
        $clone->orders[] = $this->quoteIdentifier($column) . ' ' . $direction;

        return $clone;
    }

    public function orderByRaw(string $expression): static
    {
        $clone = clone $this;
        $clone->orders[] = $expression;

        return $clone;
    }

    public function limit(int $limit): static
    {
        if ($limit < 0) {
            throw new \InvalidArgumentException('limit() ne peut pas recevoir une valeur négative.');
        }

        $clone = clone $this;
        $clone->limit = $limit;

        return $clone;
    }

    public function offset(int $offset): static
    {
        if ($offset < 0) {
            throw new \InvalidArgumentException('offset() ne peut pas recevoir une valeur négative.');
        }

        $clone = clone $this;
        $clone->offset = $offset;

        return $clone;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(): ?array
    {
        if ($this->limit === 0) {
            return null;
        }

        $stmt = $this->execute($this->toSql(forceLimit: 1), $this->selectBindings());
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return is_array($row) ? self::narrowAssoc($row) : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findAll(): array
    {
        $rows = $this->execute($this->toSql(), $this->selectBindings())->fetchAll(\PDO::FETCH_ASSOC);
        $result = [];

        foreach ($rows as $row) {
            if (is_array($row)) {
                $result[] = self::narrowAssoc($row);
            }
        }

        return $result;
    }

    /**
     * @param array<array-key, mixed> $row
     *
     * @return array<string, mixed>
     */
    private static function narrowAssoc(array $row): array
    {
        $result = [];
        foreach ($row as $key => $value) {
            $result[(string) $key] = $value;
        }

        return $result;
    }

    public function count(): int
    {
        if ($this->groups === [] && $this->havings === []) {
            $sql = 'SELECT COUNT(*) FROM ' . $this->quoteIdentifier($this->table)
                . $this->buildJoins()
                . $this->buildWheres();

            return (int) $this->execute($sql, $this->selectBindings())->fetchColumn();
        }

        $inner = 'SELECT 1 FROM ' . $this->quoteIdentifier($this->table)
            . $this->buildJoins()
            . $this->buildWheres()
            . $this->buildGroups()
            . $this->buildHavings();

        return (int) $this->execute(
            'SELECT COUNT(*) FROM (' . $inner . ') AS _count_sub',
            $this->selectBindings(),
        )->fetchColumn();
    }

    public function exists(): bool
    {
        if ($this->limit === 0) {
            return false;
        }

        $sql = 'SELECT 1 FROM ' . $this->quoteIdentifier($this->table)
            . $this->buildJoins()
            . $this->buildWheres()
            . $this->buildGroups()
            . $this->buildHavings()
            . $this->adapter->limitOffset(1, $this->offset);

        return $this->execute($sql, $this->selectBindings())->fetchColumn() !== false;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function insert(array $data): bool
    {
        if ($data === []) {
            throw new \InvalidArgumentException('insert() exige au moins une colonne.');
        }

        foreach (array_keys($data) as $col) {
            $this->assertColumnName($col);
        }

        $cols = implode(', ', array_map(fn (string $c): string => $this->quote($c), array_keys($data)));
        $places = implode(', ', array_fill(0, count($data), '?'));
        $sql = 'INSERT INTO ' . $this->quoteIdentifier($this->table) . ' (' . $cols . ') VALUES (' . $places . ')';

        $this->execute($sql, array_values($data));

        return true;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(array $data, bool $allowEmptyWhere = false): int
    {
        if ($data === []) {
            throw new \InvalidArgumentException('update() exige au moins une colonne.');
        }

        if ($this->wheres === [] && !$allowEmptyWhere) {
            throw new \LogicException('update() sans WHERE écraserait toute la table — passer allowEmptyWhere: true pour confirmer.');
        }

        $this->assertDmlClausesSupported('update');

        foreach (array_keys($data) as $col) {
            $this->assertColumnName($col);
        }

        $sets = implode(', ', array_map(
            fn (string $c): string => $this->quote($c) . ' = ?',
            array_keys($data),
        ));

        $sql = 'UPDATE ' . $this->quoteIdentifier($this->table) . ' SET ' . $sets . $this->buildWheres();

        return $this->execute(
            $sql,
            [...array_values($data), ...$this->whereBindings],
        )->rowCount();
    }

    public function delete(bool $allowEmptyWhere = false): int
    {
        if ($this->wheres === [] && !$allowEmptyWhere) {
            throw new \LogicException('delete() sans WHERE viderait toute la table — passer allowEmptyWhere: true pour confirmer.');
        }

        $this->assertDmlClausesSupported('delete');

        $sql = 'DELETE FROM ' . $this->quoteIdentifier($this->table) . $this->buildWheres();

        return $this->execute($sql, $this->whereBindings)->rowCount();
    }

    public function lastInsertId(?string $sequence = null): ?string
    {
        $id = $sequence === null ? $this->pdo->lastInsertId() : $this->pdo->lastInsertId($sequence);

        return $id === false || $id === '' ? null : $id;
    }

    public function toSql(?int $forceLimit = null): string
    {
        $cols = $this->selects === [] ? '*' : implode(', ', $this->selects);

        $sql = 'SELECT ' . $cols . ' FROM ' . $this->quoteIdentifier($this->table);
        $sql .= $this->buildJoins();
        $sql .= $this->buildWheres();
        $sql .= $this->buildGroups();
        $sql .= $this->buildHavings();
        $sql .= $this->buildOrders();

        $limit = $forceLimit ?? $this->limit;

        $sql .= $this->adapter->limitOffset($limit, $this->offset);

        return $sql;
    }

    /**
     * @return list<mixed>
     */
    public function getBindings(): array
    {
        return $this->selectBindings();
    }

    private function buildJoins(): string
    {
        return $this->joins !== [] ? ' ' . implode(' ', $this->joins) : '';
    }

    private function buildWheres(): string
    {
        return $this->buildClauseList($this->wheres, 'WHERE');
    }

    private function buildGroups(): string
    {
        return $this->groups !== [] ? ' GROUP BY ' . implode(', ', $this->groups) : '';
    }

    private function buildHavings(): string
    {
        return $this->buildClauseList($this->havings, 'HAVING');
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

    private function buildOrders(): string
    {
        return $this->orders !== [] ? ' ORDER BY ' . implode(', ', $this->orders) : '';
    }

    /**
     * @return list<mixed>
     */
    private function selectBindings(): array
    {
        return [...$this->whereBindings, ...$this->havingBindings];
    }

    private function assertDmlClausesSupported(string $method): void
    {
        if (
            $this->joins === []
            && $this->groups === []
            && $this->havings === []
            && $this->orders === []
            && $this->limit === null
            && $this->offset === null
        ) {
            return;
        }

        throw new \LogicException($method . '() ne supporte pas JOIN, GROUP BY, HAVING, ORDER BY, LIMIT ni OFFSET.');
    }

    /**
     * @param list<mixed> $bindings
     */
    private function execute(string $sql, array $bindings): \PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        if (!$stmt instanceof \PDOStatement) {
            throw new \RuntimeException('Impossible de préparer la requête SQL.');
        }

        foreach ($bindings as $index => $value) {
            $stmt->bindValue($index + 1, $value, $this->paramType($value));
        }

        if (!$stmt->execute()) {
            throw new \RuntimeException('Impossible d’exécuter la requête SQL.');
        }

        return $stmt;
    }

    private function paramType(mixed $value): int
    {
        return match (true) {
            $value === null => \PDO::PARAM_NULL,
            is_bool($value) => \PDO::PARAM_BOOL,
            is_int($value)  => \PDO::PARAM_INT,
            default         => \PDO::PARAM_STR,
        };
    }

    private function quote(string $name): string
    {
        return $this->adapter->quoteIdentifier($name);
    }

    private function quoteIdentifier(string $name): string
    {
        $parts = explode('.', $name);

        return implode('.', array_map($this->quote(...), $parts));
    }

    private function assertIdentifier(string $name): void
    {
        if (preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*(\.[a-zA-Z_][a-zA-Z0-9_]*)*$/D', $name) !== 1) {
            throw new \InvalidArgumentException('Nom de colonne/table invalide : ' . substr($name, 0, 64));
        }
    }

    private function assertColumnName(int|string $name): void
    {
        if (!is_string($name) || preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D', $name) !== 1) {
            throw new \InvalidArgumentException('Nom de colonne invalide (non qualifié attendu) : ' . substr((string) $name, 0, 64));
        }
    }
}
