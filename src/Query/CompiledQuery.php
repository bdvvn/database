<?php

declare(strict_types=1);

namespace Bdvvn\Database\Query;

final readonly class CompiledQuery
{
    /**
     * @param list<mixed> $bindings
     */
    public function __construct(
        public string $sql,
        public array $bindings,
    ) {
    }
}
