<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Tests\Support;

use Psr\Log\AbstractLogger;
use Stringable;

/**
 * Collects the SQL statements that a database connection sends, for a test that counts them.
 */
final class StatementLog extends AbstractLogger
{
    /** @var list<string> */
    private array $statements = [];

    /**
     * @param array<array-key, mixed> $context
     */
    public function log(mixed $level, string|Stringable $message, array $context = []): void
    {
        $sql = $context['sql'] ?? null;
        if (is_string($sql)) {
            $this->statements[] = $sql;
        }
    }

    /**
     * @return list<string> the statements since the last call
     */
    public function take(): array
    {
        $statements = $this->statements;
        $this->statements = [];

        return $statements;
    }
}
