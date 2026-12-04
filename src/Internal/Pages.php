<?php

declare(strict_types=1);

namespace Astrada\Internal;

use Astrada\Page;

/**
 * Reads a list model into a Page and walks every page: a port of the Python SDK's
 * astrada/pagination.py and the paging helpers of astrada/resources.py.
 *
 * The card APIs page with `cursor` or `offset` and say where the next page starts in
 * `_links.next`; the Banking API pages with `cursor` and says it in `pagination.cursor` and
 * `pagination.hasMore`.
 *
 * @internal
 */
final class Pages
{
    /** @return Page<mixed> */
    public static function page(mixed $raw): Page
    {
        $cursor = self::nextCursor($raw);
        return new Page(self::items($raw), $cursor !== null, $cursor, $raw);
    }

    /**
     * Every item, page after page; stops when the API points back at a page already read.
     *
     * @template T
     * @param callable(?string): Page<T> $fetch the page at a cursor (null: the first page)
     * @return \Generator<int, T>
     */
    public static function every(callable $fetch): \Generator
    {
        $cursor = null;
        $seen = [];
        while (true) {
            $page = $fetch($cursor);
            foreach ($page->items as $item) {
                yield $item;
            }
            if (!$page->hasMore || $page->nextCursor === null || isset($seen[$page->nextCursor])) {
                return;
            }
            $seen[$page->nextCursor] = true;
            $cursor = $page->nextCursor;
        }
    }

    /** @return list<mixed> */
    private static function items(mixed $page): array
    {
        $items = self::get($page, 'items');
        if (is_array($items)) {
            return array_values($items);
        }
        $embedded = self::get($page, 'embedded');
        if (self::isModel($embedded)) {
            foreach (array_keys($embedded::openAPITypes()) as $name) {
                $value = self::get($embedded, (string) $name);
                if (is_array($value)) {
                    return array_values($value);
                }
            }
        }
        return [];
    }

    /**
     * Where the next page starts: its cursor, or its offset as a string; null on the last page.
     */
    private static function nextCursor(mixed $page): ?string
    {
        $pagination = self::get($page, 'pagination');
        if (is_object($pagination) && method_exists($pagination, 'getHasMore')) {
            $cursor = self::get($pagination, 'cursor');
            if ($pagination->getHasMore() && is_string($cursor) && $cursor !== '') {
                return $cursor;
            }
            return null;
        }
        $next = self::get(self::get($page, 'links'), 'next');
        $href = self::get($next, 'href');
        if (!is_string($href) || $href === '') {
            return null;
        }
        $query = parse_url($href, PHP_URL_QUERY);
        if (!is_string($query)) {
            return null;
        }
        $values = [];
        foreach (explode('&', $query) as $pair) {
            if ($pair === '') {
                continue;
            }
            [$key, $value] = array_pad(explode('=', $pair, 2), 2, '');
            $key = urldecode($key);
            // The first value of each key, as Python's parse_qs(...)[key][0]; blank values are skipped.
            if ($value !== '' && !isset($values[$key])) {
                $values[$key] = urldecode($value);
            }
        }
        if (isset($values['cursor'])) {
            return $values['cursor'];
        }
        if (isset($values['offset']) && is_numeric($values['offset'])) {
            return (string) (int) (float) $values['offset'];
        }
        return null;
    }

    /** @phpstan-assert-if-true \Astrada\Model\ModelInterface|\Astrada\Banking\Model\ModelInterface|\Astrada\Sandbox\Model\ModelInterface $value */
    private static function isModel(mixed $value): bool
    {
        return $value instanceof \Astrada\Model\ModelInterface
            || $value instanceof \Astrada\Banking\Model\ModelInterface
            || $value instanceof \Astrada\Sandbox\Model\ModelInterface;
    }

    private static function get(mixed $model, string $property): mixed
    {
        if (!self::isModel($model)) {
            return null;
        }
        $getter = $model::getters()[$property] ?? null;
        return $getter !== null && method_exists($model, $getter) ? $model->$getter() : null;
    }
}
