<?php

declare(strict_types=1);

namespace Bdvvn\Database\Adapter;

abstract class AbstractSqlAdapter implements SqlAdapter
{
    public function quoteIdentifier(string $identifier): string
    {
        $quote = $this->quoteCharacter();

        return $quote . str_replace($quote, $quote . $quote, $identifier) . $quote;
    }

    public function limitOffset(?int $limit, ?int $offset): string
    {
        if ($limit !== null && $limit < 0) {
            throw new \InvalidArgumentException('LIMIT ne peut pas être négatif.');
        }

        if ($offset !== null && $offset < 0) {
            throw new \InvalidArgumentException('OFFSET ne peut pas être négatif.');
        }

        if ($limit === null && $offset === null) {
            return '';
        }

        if ($limit === null) {
            return $this->offsetWithoutLimit($offset);
        }

        $sql = ' LIMIT ' . (string) $limit;

        if ($offset !== null) {
            $sql .= ' OFFSET ' . $offset;
        }

        return $sql;
    }

    abstract protected function quoteCharacter(): string;

    protected function offsetWithoutLimit(int $offset): string
    {
        return ' OFFSET ' . $offset;
    }
}
