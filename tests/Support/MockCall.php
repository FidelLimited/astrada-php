<?php

declare(strict_types=1);

namespace Astrada\Tests\Support;

/** One API call a MockApi received. */
final class MockCall
{
    /**
     * @param array<string, list<string>> $query
     * @param array<string, string> $headers names in lower case
     */
    public function __construct(
        public readonly string $operation,
        public readonly string $method,
        public readonly string $path,
        public readonly array $query,
        public readonly mixed $body,
        public readonly array $headers,
    ) {
    }

    /** The first value of a query parameter, or null. */
    public function query(string $name): ?string
    {
        return $this->query[$name][0] ?? null;
    }
}
