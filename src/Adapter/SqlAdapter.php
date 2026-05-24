<?php

declare(strict_types=1);

namespace Bdvvn\Database\Adapter;

interface SqlAdapter
{
    public function quoteIdentifier(string $identifier): string;

    public function limitOffset(?int $limit, ?int $offset): string;
}
