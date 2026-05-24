<?php

declare(strict_types=1);

namespace Bdvvn\Database\Adapter;

final class PostgreSqlAdapter extends AbstractSqlAdapter
{
    protected function quoteCharacter(): string
    {
        return '"';
    }
}
