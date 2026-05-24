<?php

declare(strict_types=1);

namespace Bdvvn\Database\Adapter;

final class SqliteAdapter extends AbstractSqlAdapter
{
    protected function quoteCharacter(): string
    {
        return '`';
    }

    protected function offsetWithoutLimit(int $offset): string
    {
        return ' LIMIT -1 OFFSET ' . $offset;
    }
}
