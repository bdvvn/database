<?php

declare(strict_types=1);

namespace Bdvvn\Database\Tests\Unit;

use Bdvvn\Database\Query\SqlOperator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SqlOperator::class)]
final class SqlOperatorTest extends TestCase
{
    public function test_for_where_accepts_comparison_and_like(): void
    {
        self::assertSame(SqlOperator::Equal, SqlOperator::forWhere('='));
        self::assertSame(SqlOperator::Like, SqlOperator::forWhere('LIKE'));
    }

    public function test_for_where_normalizes_case(): void
    {
        self::assertSame(SqlOperator::Like, SqlOperator::forWhere('like'));
        self::assertSame(SqlOperator::NotLike, SqlOperator::forWhere('not like'));
    }

    public function test_for_where_rejects_unknown_operator(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        SqlOperator::forWhere('UNION');
    }

    public function test_for_join_rejects_like(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        SqlOperator::forJoin('LIKE');
    }

    public function test_for_join_accepts_comparison(): void
    {
        self::assertSame(SqlOperator::Equal, SqlOperator::forJoin('='));
    }

    public function test_is_comparison(): void
    {
        self::assertTrue(SqlOperator::Equal->isComparison());
        self::assertFalse(SqlOperator::Like->isComparison());
    }
}
