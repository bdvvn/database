<?php

declare(strict_types=1);

namespace Bdvvn\Database\Tests\Unit;

use Bdvvn\Database\Adapter\MySqlAdapter;
use Bdvvn\Database\Adapter\PostgreSqlAdapter;
use Bdvvn\Database\Adapter\SqliteAdapter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(MySqlAdapter::class)]
#[CoversClass(PostgreSqlAdapter::class)]
#[CoversClass(SqliteAdapter::class)]
final class AdapterTest extends TestCase
{
    public function test_quote_identifier_per_dialect(): void
    {
        self::assertSame('`col`', (new MySqlAdapter())->quoteIdentifier('col'));
        self::assertSame('"col"', (new PostgreSqlAdapter())->quoteIdentifier('col'));
        self::assertSame('`col`', (new SqliteAdapter())->quoteIdentifier('col'));
    }

    public function test_quote_identifier_escapes_quote_character(): void
    {
        // Un backtick dans l'identifiant doit être doublé, pas laissé tel quel.
        self::assertSame('`a``b`', (new MySqlAdapter())->quoteIdentifier('a`b'));
        self::assertSame('"a""b"', (new PostgreSqlAdapter())->quoteIdentifier('a"b'));
    }

    public function test_limit_offset_both(): void
    {
        self::assertSame(' LIMIT 10 OFFSET 5', (new PostgreSqlAdapter())->limitOffset(10, 5));
    }

    public function test_limit_offset_none(): void
    {
        self::assertSame('', (new MySqlAdapter())->limitOffset(null, null));
    }

    public function test_offset_without_limit_per_dialect(): void
    {
        self::assertSame(' OFFSET 5', (new PostgreSqlAdapter())->limitOffset(null, 5));
        self::assertSame(' LIMIT 18446744073709551615 OFFSET 5', (new MySqlAdapter())->limitOffset(null, 5));
        self::assertSame(' LIMIT -1 OFFSET 5', (new SqliteAdapter())->limitOffset(null, 5));
    }

    public function test_negative_limit_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new SqliteAdapter())->limitOffset(-1, null);
    }

    public function test_negative_offset_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new SqliteAdapter())->limitOffset(10, -1);
    }
}
