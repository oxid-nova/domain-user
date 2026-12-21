<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Storage;

use LogicException;

/**
 * One row of a query result, with typed access to its columns. The database drivers give each value as a
 * string, an integer, a boolean or null.
 */
final readonly class Row
{
    /**
     * @param array<string, mixed> $values
     */
    public function __construct(private array $values)
    {
    }

    public function string(string $column): string
    {
        $value = $this->values[$column] ?? null;
        if (!is_string($value) && !is_int($value)) {
            throw new LogicException(sprintf('The column "%s" holds no text.', $column));
        }

        return (string) $value;
    }

    public function stringOrNull(string $column): ?string
    {
        return ($this->values[$column] ?? null) === null ? null : $this->string($column);
    }

    public function integer(string $column): int
    {
        $value = $this->values[$column] ?? null;
        if (!is_numeric($value)) {
            throw new LogicException(sprintf('The column "%s" holds no number.', $column));
        }

        return (int) $value;
    }

    /**
     * MySQL gives a boolean column as 0 or 1, PostgreSQL as a boolean.
     */
    public function flag(string $column): bool
    {
        $value = $this->values[$column] ?? null;

        return is_bool($value) ? $value : $this->integer($column) === 1;
    }
}
