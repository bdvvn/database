<?php

declare(strict_types=1);

namespace Bdvvn\Database;

use Bdvvn\Database\Execution\Executor;
use Bdvvn\Database\Query\Compiler;
use Bdvvn\Database\Query\IdentifierValidator;
use Bdvvn\Database\Query\QueryState;
use Bdvvn\Database\Query\SqlOperator;

/**
 * Façade fluide et immuable pour construire et exécuter des requêtes SQL.
 *
 * Responsabilités conservées ici :
 *  - validation des identifiants et opérateurs (déléguée à {@see IdentifierValidator} / {@see SqlOperator}) ;
 *  - construction incrémentale d'un {@see QueryState} via le pattern clone-on-modify ;
 *  - orchestration : appel au {@see Compiler} puis à l'{@see Executor}.
 *
 * Construit normalement via {@see Connection::from()} ; le constructeur reste public
 * pour autoriser l'injection de doubles en test.
 */
final class QueryBuilder
{
    private QueryState $state;

    public function __construct(
        private readonly Executor $executor,
        private readonly Compiler $compiler,
        private readonly IdentifierValidator $validator,
        string $table,
        ?string $alias = null,
    ) {
        $this->validator->assertQualified($table);

        if ($alias !== null) {
            $this->validator->assertSimple($alias);
        }

        $this->state = new QueryState($table, $alias);
    }

    // ------------------------------------------------------------------
    // SELECT
    // ------------------------------------------------------------------

    public function select(string ...$columns): static
    {
        $this->validator->assertAllQualified($columns);

        return $this->withState($this->state->withSelects(
            array_values(array_map($this->quoteQualified(...), $columns)),
        ));
    }

    /**
     * @param array<mixed> $bindings
     */
    public function selectRaw(string $expression, array $bindings = []): static
    {
        self::assertRawFragment($expression, 'selectRaw');

        return $this->withState($this->state->withAddedSelects([$expression], array_values($bindings)));
    }

    public function addSelect(string ...$columns): static
    {
        $this->validator->assertAllQualified($columns);

        return $this->withState($this->state->withAddedSelects(
            array_values(array_map($this->quoteQualified(...), $columns)),
        ));
    }

    // ------------------------------------------------------------------
    // JOIN
    // ------------------------------------------------------------------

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
        $this->validator->assertQualified($table);

        return $this->withState($this->state->withAddedJoin(
            'CROSS JOIN ' . $this->quoteQualified($table),
        ));
    }

    /**
     * @param array<mixed> $bindings
     */
    public function joinRaw(string $sql, array $bindings = []): static
    {
        self::assertRawFragment($sql, 'joinRaw');

        return $this->withState($this->state->withAddedJoin($sql, array_values($bindings)));
    }

    private function addJoin(
        string $type,
        string $table,
        string $first,
        string $operator,
        string $second,
    ): static {
        $this->validator->assertQualified($table);
        $this->validator->assertQualified($first);
        $this->validator->assertQualified($second);

        $sql = sprintf(
            '%s JOIN %s ON %s %s %s',
            $type,
            $this->quoteQualified($table),
            $this->quoteQualified($first),
            SqlOperator::forJoin($operator)->value,
            $this->quoteQualified($second),
        );

        return $this->withState($this->state->withAddedJoin($sql));
    }

    // ------------------------------------------------------------------
    // WHERE
    // ------------------------------------------------------------------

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
        self::assertRawFragment($sql, 'whereRaw');

        return $this->withState($this->state->withAddedWhere('AND', $sql, array_values($bindings)));
    }

    /**
     * @param array<mixed> $bindings
     */
    public function orWhereRaw(string $sql, array $bindings = []): static
    {
        self::assertRawFragment($sql, 'orWhereRaw');

        return $this->withState($this->state->withAddedWhere('OR', $sql, array_values($bindings)));
    }

    private function addWhere(string $boolean, string $column, string $operator, mixed $value): static
    {
        $this->validator->assertQualified($column);
        $op = SqlOperator::forWhere($operator);

        if ($value === null) {
            throw new \InvalidArgumentException("where('$column', '$op->value', null) ne correspond jamais en SQL — utiliser whereNull()/whereNotNull().");
        }

        return $this->withState($this->state->withAddedWhere(
            $boolean,
            $this->quoteQualified($column) . ' ' . $op->value . ' ?',
            [$value],
        ));
    }

    private function addWhereNull(string $boolean, string $column, string $nullOp): static
    {
        $this->validator->assertQualified($column);

        return $this->withState($this->state->withAddedWhere(
            $boolean,
            $this->quoteQualified($column) . ' ' . $nullOp,
        ));
    }

    /**
     * @param array<mixed> $values
     */
    private function addWhereIn(string $boolean, string $column, array $values, string $inOp): static
    {
        $this->validator->assertQualified($column);

        if ($values === []) {
            return $this->withState($this->state->withAddedWhere(
                $boolean,
                $inOp === 'IN' ? '1 = 0' : '1 = 1',
            ));
        }

        $placeholders = implode(', ', array_fill(0, count($values), '?'));

        return $this->withState($this->state->withAddedWhere(
            $boolean,
            $this->quoteQualified($column) . ' ' . $inOp . ' (' . $placeholders . ')',
            array_values($values),
        ));
    }

    private function addWhereBetween(string $boolean, string $column, string $betweenOp, mixed $min, mixed $max): static
    {
        $this->validator->assertQualified($column);

        return $this->withState($this->state->withAddedWhere(
            $boolean,
            $this->quoteQualified($column) . ' ' . $betweenOp . ' ? AND ?',
            [$min, $max],
        ));
    }

    // ------------------------------------------------------------------
    // GROUP BY / HAVING
    // ------------------------------------------------------------------

    public function groupBy(string ...$columns): static
    {
        $this->validator->assertAllQualified($columns);

        return $this->withState($this->state->withAddedGroups(
            array_values(array_map($this->quoteQualified(...), $columns)),
        ));
    }

    /**
     * @param array<mixed> $bindings
     */
    public function groupByRaw(string $expression, array $bindings = []): static
    {
        self::assertRawFragment($expression, 'groupByRaw');

        return $this->withState($this->state->withAddedGroups([$expression], array_values($bindings)));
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
        self::assertRawFragment($sql, 'havingRaw');

        return $this->withState($this->state->withAddedHaving('AND', $sql, array_values($bindings)));
    }

    private function addHaving(string $boolean, string $column, string $operator, mixed $value): static
    {
        $this->validator->assertQualified($column);
        $op = SqlOperator::forHaving($operator);

        if ($value === null) {
            throw new \InvalidArgumentException("having('$column', '$op->value', null) ne correspond jamais en SQL — utiliser havingRaw() avec IS NULL/IS NOT NULL.");
        }

        return $this->withState($this->state->withAddedHaving(
            $boolean,
            $this->quoteQualified($column) . ' ' . $op->value . ' ?',
            [$value],
        ));
    }

    // ------------------------------------------------------------------
    // ORDER / LIMIT / OFFSET
    // ------------------------------------------------------------------

    public function orderBy(string $column, string $direction = 'ASC'): static
    {
        $this->validator->assertQualified($column);

        $direction = strtoupper($direction);
        if ($direction !== 'ASC' && $direction !== 'DESC') {
            throw new \InvalidArgumentException('orderBy() direction doit être ASC ou DESC, reçu : ' . substr($direction, 0, 16));
        }

        return $this->withState($this->state->withAddedOrder(
            $this->quoteQualified($column) . ' ' . $direction,
        ));
    }

    /**
     * @param array<mixed> $bindings
     */
    public function orderByRaw(string $expression, array $bindings = []): static
    {
        self::assertRawFragment($expression, 'orderByRaw');

        return $this->withState($this->state->withAddedOrder($expression, array_values($bindings)));
    }

    public function limit(int $limit): static
    {
        if ($limit < 0) {
            throw new \InvalidArgumentException('limit() ne peut pas recevoir une valeur négative.');
        }

        return $this->withState($this->state->withLimit($limit));
    }

    public function offset(int $offset): static
    {
        if ($offset < 0) {
            throw new \InvalidArgumentException('offset() ne peut pas recevoir une valeur négative.');
        }

        return $this->withState($this->state->withOffset($offset));
    }

    // ------------------------------------------------------------------
    // Lecture
    // ------------------------------------------------------------------

    /**
     * @return array<string, mixed>|null
     */
    public function find(): ?array
    {
        // Court-circuit : limit(0) n'attend explicitement aucune ligne, inutile d'aller jusqu'à la base.
        if ($this->state->limit === 0) {
            return null;
        }

        $query = $this->compiler->compileSelect($this->state, forceLimit: 1);

        return $this->executor->fetchOne($query->sql, $query->bindings);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findAll(): array
    {
        $query = $this->compiler->compileSelect($this->state);

        return $this->executor->fetchAll($query->sql, $query->bindings);
    }

    public function count(): int
    {
        $query = $this->compiler->compileCount($this->state);
        $value = $this->executor->fetchValue($query->sql, $query->bindings);

        return is_numeric($value) ? (int) $value : 0;
    }

    public function exists(): bool
    {
        // Cf. find() : limit(0) garantit "aucune ligne", inutile de prouver l'existence.
        if ($this->state->limit === 0) {
            return false;
        }

        $query = $this->compiler->compileExists($this->state);

        return $this->executor->fetchValue($query->sql, $query->bindings) !== false;
    }

    // ------------------------------------------------------------------
    // Écriture
    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $data
     */
    public function insert(array $data): bool
    {
        if ($data === []) {
            throw new \InvalidArgumentException('insert() exige au moins une colonne.');
        }

        foreach (array_keys($data) as $col) {
            $this->validator->assertSimple($col);
        }

        $query = $this->compiler->compileInsert($this->state, $data);
        $this->executor->execute($query->sql, $query->bindings);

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

        if ($this->state->wheres === [] && !$allowEmptyWhere) {
            throw new \LogicException('update() sans WHERE écraserait toute la table — passer allowEmptyWhere: true pour confirmer.');
        }

        $this->assertDmlClausesSupported('update');

        foreach (array_keys($data) as $col) {
            $this->validator->assertSimple($col);
        }

        $query = $this->compiler->compileUpdate($this->state, $data);

        return $this->executor->execute($query->sql, $query->bindings);
    }

    public function delete(bool $allowEmptyWhere = false): int
    {
        if ($this->state->wheres === [] && !$allowEmptyWhere) {
            throw new \LogicException('delete() sans WHERE viderait toute la table — passer allowEmptyWhere: true pour confirmer.');
        }

        $this->assertDmlClausesSupported('delete');

        $query = $this->compiler->compileDelete($this->state);

        return $this->executor->execute($query->sql, $query->bindings);
    }

    public function lastInsertId(?string $sequence = null): ?string
    {
        if ($sequence !== null) {
            $this->validator->assertQualified($sequence);
        }

        return $this->executor->lastInsertId($sequence);
    }

    // ------------------------------------------------------------------
    // Introspection
    // ------------------------------------------------------------------

    public function toSql(?int $forceLimit = null): string
    {
        return $this->compiler->compileSelect($this->state, $forceLimit)->sql;
    }

    /**
     * @return list<mixed>
     */
    public function getBindings(): array
    {
        return $this->state->selectBindings();
    }

    // ------------------------------------------------------------------
    // Internes
    // ------------------------------------------------------------------

    private function withState(QueryState $state): static
    {
        $clone = clone $this;
        $clone->state = $state;

        return $clone;
    }

    private function assertDmlClausesSupported(string $method): void
    {
        if ($this->state->alias !== null) {
            throw new \LogicException($method . '() ne supporte pas les alias de table — utiliser from() sans alias pour un UPDATE/DELETE.');
        }

        if ($this->state->isPlainConditional()) {
            return;
        }

        throw new \LogicException($method . '() ne supporte pas JOIN, GROUP BY, HAVING, ORDER BY, LIMIT ni OFFSET.');
    }

    private static function assertRawFragment(string $fragment, string $method): void
    {
        if (trim($fragment) === '') {
            throw new \InvalidArgumentException($method . '() exige un fragment SQL non vide.');
        }

        if (str_contains($fragment, "\0")) {
            throw new \InvalidArgumentException($method . '() refuse les octets NUL dans un fragment SQL brut.');
        }
    }

    private function quoteQualified(string $name): string
    {
        return $this->compiler->quoteQualified($name);
    }
}
