<?php

declare(strict_types=1);

namespace Bdvvn\Database\Adapter;

final class MySqlAdapter extends AbstractSqlAdapter
{
    protected function quoteCharacter(): string
    {
        return '`';
    }

    protected function offsetWithoutLimit(int $offset): string
    {
        return ' LIMIT 18446744073709551615 OFFSET ' . $offset;
    }
}
