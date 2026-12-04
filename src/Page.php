<?php

declare(strict_types=1);

namespace Astrada;

/**
 * One page of a list.
 *
 * - $items: the page's items
 * - $hasMore: true when another page follows
 * - $nextCursor: pass it as `cursor:` to get the next page; null on the last page. It comes from the
 *   API's next-page link (for lists that page by offset it is that offset, as a string)
 * - $raw: the list model the API answered with, for its other fields (links, totalItems)
 *
 * @template T
 * @implements \IteratorAggregate<int, T>
 */
final class Page implements \IteratorAggregate, \Countable
{
    /**
     * @param list<T> $items
     */
    public function __construct(
        public readonly array $items,
        public readonly bool $hasMore,
        public readonly ?string $nextCursor,
        public readonly mixed $raw = null,
    ) {
    }

    /** @return \ArrayIterator<int, T> */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->items);
    }

    public function count(): int
    {
        return count($this->items);
    }
}
