<?php

declare(strict_types=1);

namespace Astrada\Tests\Support;

use Psr\SimpleCache\CacheInterface;

/**
 * A PSR-16 cache in memory with its own clock, standing in for Redis or APCu in the token cache
 * tests. Shared between Clients to play the part of one cache across PHP-FPM requests.
 */
final class ArrayCache implements CacheInterface
{
    /** @var array<string, array{0: mixed, 1: ?float}> value and expiry */
    public array $items = [];
    public float $now = 1_000_000.0;
    public int $sets = 0;
    public int $deletes = 0;
    public bool $broken = false;

    public function get(string $key, mixed $default = null): mixed
    {
        $this->fail();
        if (!isset($this->items[$key])) {
            return $default;
        }
        [$value, $expires] = $this->items[$key];
        if ($expires !== null && $this->now >= $expires) {
            unset($this->items[$key]);
            return $default;
        }
        return $value;
    }

    public function set(string $key, mixed $value, null|int|\DateInterval $ttl = null): bool
    {
        $this->fail();
        $this->sets++;
        $this->items[$key] = [$value, is_int($ttl) ? $this->now + $ttl : null];
        return true;
    }

    public function delete(string $key): bool
    {
        $this->fail();
        $this->deletes++;
        unset($this->items[$key]);
        return true;
    }

    public function clear(): bool
    {
        $this->items = [];
        return true;
    }

    /** @return iterable<string, mixed> */
    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $out = [];
        foreach ($keys as $key) {
            $out[$key] = $this->get($key, $default);
        }
        return $out;
    }

    /** @param iterable<string, mixed> $values */
    public function setMultiple(iterable $values, null|int|\DateInterval $ttl = null): bool
    {
        foreach ($values as $key => $value) {
            $this->set($key, $value, $ttl);
        }
        return true;
    }

    public function deleteMultiple(iterable $keys): bool
    {
        foreach ($keys as $key) {
            $this->delete($key);
        }
        return true;
    }

    public function has(string $key): bool
    {
        return $this->get($key) !== null;
    }

    private function fail(): void
    {
        if ($this->broken) {
            throw new \RuntimeException('cache down');
        }
    }
}
