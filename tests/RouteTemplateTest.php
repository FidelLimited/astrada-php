<?php

declare(strict_types=1);

namespace Astrada\Tests;

use Astrada\Exceptions\SandboxOnlyException;
use Astrada\Http\IdempotencyPolicy;
use Astrada\Http\IdempotentRoutes;
use Astrada\Http\RouteTemplate;
use Astrada\Http\SandboxRoutes;
use Astrada\Tests\Support\Fake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Route tables are path templates, matched segment by segment (src/Http/RouteTemplate.php). */
final class RouteTemplateTest extends TestCase
{
    /** @return array<string, array{0: string, 1: string, 2: bool}> */
    public static function cases(): array
    {
        return [
            'fixed path' => ['/subaccounts', '/subaccounts', true],
            'root' => ['/', '/', true],
            'a parameter' => ['/subaccounts/{subaccountId}/team-link', '/subaccounts/abc/team-link', true],
            'a parameter with odd characters' => ['/subaccounts/{subaccountId}', '/subaccounts/a b%{}.', true],
            'an empty segment for the parameter' => ['/subaccounts/{subaccountId}/team-link', '/subaccounts//team-link', false],
            'a trailing slash' => ['/subaccounts', '/subaccounts/', false],
            'a trailing slash after a parameter' => ['/subaccounts/{subaccountId}', '/subaccounts/abc/', false],
            'nothing for the parameter' => ['/subaccounts/{subaccountId}', '/subaccounts/', false],
            'one segment too many' => ['/subaccounts/{subaccountId}', '/subaccounts/abc/def', false],
            'one segment too few' => ['/subaccounts/{subaccountId}/team-link', '/subaccounts/abc', false],
            'a prefix only' => ['/simulate/transactions', '/simulate/transactions-x', false],
            'case counts' => ['/subaccounts', '/Subaccounts', false],
            'no leading slash' => ['/subaccounts', 'subaccounts', false],
            'a newline after the path' => ['/subaccounts', "/subaccounts\n", false],
            'a literal brace path is not a parameter' => ['/{}', '/x', false],
        ];
    }

    #[DataProvider('cases')]
    public function testMatchesSegmentBySegment(string $template, string $path, bool $expected): void
    {
        self::assertSame($expected, RouteTemplate::matches($template, $path));
    }

    public function testTheTablesHoldTemplatesWithLowerCaseFixedSegments(): void
    {
        $routes = [...SandboxRoutes::ROUTES, ...IdempotentRoutes::ROUTES['main'], ...IdempotentRoutes::ROUTES['banking']];
        self::assertNotEmpty($routes);
        foreach ($routes as [$method, $template]) {
            self::assertContains($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE']);
            self::assertStringStartsWith('/', $template);
            foreach (explode('/', substr($template, 1)) as $segment) {
                $parameter = str_starts_with($segment, '{') && str_ends_with($segment, '}');
                self::assertTrue($parameter || ($segment !== '' && strtolower($segment) === $segment
                    && !str_contains($segment, '{') && !str_contains($segment, '}')), $template);
            }
        }
    }

    public function testIdempotentCreatesAreFoundByTheirDecodedLowerCasePath(): void
    {
        self::assertTrue(IdempotencyPolicy::declared('post', '/subaccounts', 'main'));
        self::assertTrue(IdempotencyPolicy::declared('POST', '/SubAccounts', 'main'));
        self::assertTrue(IdempotencyPolicy::declared('POST', '/subaccounts/2f1c/team-link', 'main'));
        self::assertTrue(IdempotencyPolicy::declared('POST', '/subaccounts/a%20b/team%2Dlink', 'main'));
        self::assertFalse(IdempotencyPolicy::declared('POST', '/subaccounts/a%2Fb/team-link', 'main'), 'an encoded / splits the id');
        self::assertFalse(IdempotencyPolicy::declared('POST', '/subaccounts//team-link', 'main'));
        self::assertFalse(IdempotencyPolicy::declared('POST', '/subaccounts/', 'main'));
        self::assertFalse(IdempotencyPolicy::declared('GET', '/subaccounts', 'main'));
        self::assertFalse(IdempotencyPolicy::declared('POST', '/subaccounts', 'banking'));
        self::assertFalse(IdempotencyPolicy::declared('POST', '', 'main'));
    }

    public function testRequestGivesTheSandboxCheckToSandboxOnlyRoutes(): void
    {
        foreach ([['DELETE', '/subaccounts/abc'], ['delete', '/SubAccounts/%61bc'], ['POST', '/simulate/transactions/abc'],
            ['DELETE', '/card-subscriptions/abc/']] as [$method, $path]) {
            $fake = new Fake([], ['environment' => 'production']);
            try {
                $fake->client->request($method, $path);
                self::fail("expected SandboxOnlyException for $method $path");
            } catch (SandboxOnlyException) {
                self::assertSame([], $fake->requests());
            }
        }
        foreach ([['GET', '/subaccounts/abc'], ['DELETE', '/subaccounts/abc/team-link'], ['DELETE', '/subaccounts']] as [$method, $path]) {
            $fake = new Fake([Fake::token(), Fake::json(200, [])], ['environment' => 'production']);
            self::assertSame([], $fake->client->request($method, $path), "$method $path is not sandbox-only");
        }
    }
}
