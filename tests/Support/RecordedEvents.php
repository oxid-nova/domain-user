<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Tests\Support;

use OxidNova\KernelContracts\EventRecorder;

/**
 * The event recorder of the tests. The kernel writes an event into its outbox; the tests keep it in memory.
 */
final class RecordedEvents implements EventRecorder
{
    /** @var list<array{string, int, array<string, mixed>}> type, version and payload of each event */
    public array $events = [];

    public function record(string $type, int $version, array $payload): void
    {
        $this->events[] = [$type, $version, $payload];
    }
}
