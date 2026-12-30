<?php

declare(strict_types=1);

namespace Ladybug\Laravel\Tests;

use DebugBar\Storage\StorageInterface;

final class MemoryStorage implements StorageInterface
{
    /** @var array<string, array<mixed>> */
    private array $requests = [];

    #[\Override]
    public function save(string $id, array $data): void
    {
        $this->requests[$id] = $data;
    }

    #[\Override]
    public function get(string $id): array
    {
        return $this->requests[$id] ?? [];
    }

    #[\Override]
    public function find(array $filters = [], int $max = 20, int $offset = 0): array
    {
        $found = array_filter(
            array_column(array_reverse($this->requests), '__meta'),
            static fn(array $meta): bool => [] === array_diff_assoc($filters, $meta),
        );

        return array_slice(array_values($found), $offset, $max);
    }

    #[\Override]
    public function clear(): void
    {
        $this->requests = [];
    }

    #[\Override]
    public function prune(int $hours = 24): void {}
}
