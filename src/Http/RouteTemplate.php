<?php

declare(strict_types=1);

namespace Astrada\Http;

/**
 * Matches a request path against a path template from the API definitions
 * (`/subaccounts/{subaccountId}/team-link`), segment by segment, with no regular expressions.
 *
 * @internal
 */
final class RouteTemplate
{
    /**
     * True when $path has as many `/`-separated segments as $template and each one fits: a
     * `{name}` segment of the template takes any one non-empty segment, every other segment must
     * be equal (case-sensitive: callers pass the path in the case the template is written in).
     * So `/subaccounts/{id}` takes `/subaccounts/abc` but not `/subaccounts/`, `/subaccounts//`
     * or `/subaccounts/abc/team-link`.
     */
    public static function matches(string $template, string $path): bool
    {
        $wanted = explode('/', $template);
        $given = explode('/', $path);
        if (count($wanted) !== count($given)) {
            return false;
        }
        foreach ($wanted as $i => $segment) {
            if (self::isParameter($segment) ? $given[$i] === '' : $given[$i] !== $segment) {
                return false;
            }
        }
        return true;
    }

    private static function isParameter(string $segment): bool
    {
        return strlen($segment) > 2 && str_starts_with($segment, '{') && str_ends_with($segment, '}');
    }
}
