<?php

declare(strict_types=1);

namespace Astrada\Tests\Support;

use Astrada\Client;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;

/**
 * A Client whose requests go to answers chosen by operation (listWebhooks, createWebhook, ...), for
 * the cookbook tests: the PHP counterpart of the Python SDK's MockAstrada and the Java examples'
 * MockApi. It signs in by itself (each sign-in names the client id it was asked for and, when
 * given, states $scopes), records every API call in order, and sends nothing over the network.
 */
final class MockApi
{
    /** method, path pattern (after the base URL), operation */
    private const ROUTES = [
        ['GET', '#^/webhooks$#', 'listWebhooks'],
        ['POST', '#^/webhooks$#', 'createWebhook'],
        ['PATCH', '#^/webhooks/[^/]+$#', 'updateWebhook'],
        ['DELETE', '#^/webhooks/[^/]+$#', 'deleteWebhook'],
        ['GET', '#^/subaccounts$#', 'listSubaccounts'],
        ['POST', '#^/subaccounts$#', 'createSubaccount'],
        ['GET', '#^/card-subscriptions$#', 'listCardSubscriptions'],
        ['GET', '#^/transactions$#', 'listTransactions'],
        ['GET', '#^/transaction-messages/[^/]+$#', 'getTransactionMessage'],
        ['POST', '#^/network-bulk-feeds$#', 'createNetworkBulkFeed'],
        ['GET', '#^/network-bulk-feeds$#', 'listNetworkBulkFeeds'],
        ['GET', '#^/network-bulk-feeds/[^/]+$#', 'getNetworkBulkFeed'],
    ];

    public readonly Client $client;
    /** @var list<MockCall> the API calls, in order (not the sign-ins) */
    public array $calls = [];
    /** @var list<string> the client id of each sign-in, in order */
    public array $logins = [];
    /** @var list<float> the waits between retries */
    public array $sleeps = [];
    /** @var array<string, callable(MockCall): array{0: int, 1: mixed}> */
    private array $answers = [];

    /**
     * @param array<string, mixed> $options more Client constructor arguments (retries default 0)
     * @param string|null $scopes the scope each sign-in states
     */
    public function __construct(array $options = [], private readonly ?string $scopes = null)
    {
        $handler = function (RequestInterface $request, array $handlerOptions): PromiseInterface {
            return Create::promiseFor($this->answer($request));
        };
        $this->client = new Client(...array_merge([
            'environment' => 'sandbox',
            'accountId' => Fake::ACCOUNT,
            'clientId' => 'backend-client',
            'clientSecret' => 'backend-secret',
            'retries' => 0,
            'handler' => $handler,
            'sleep' => function (float $seconds): void {
                $this->sleeps[] = $seconds;
            },
        ], $options));
    }

    /**
     * Answers $operation with $status and $body, or with what $handler returns for each call.
     *
     * @param (callable(MockCall): array{0: int, 1: mixed})|null $handler
     */
    public function respond(string $operation, int $status = 200, mixed $body = null, ?callable $handler = null): self
    {
        $this->answers[$operation] = $handler ?? static fn (MockCall $call): array => [$status, $body];
        return $this;
    }

    /** @return list<string> the operation of each call, in order */
    public function operations(): array
    {
        return array_map(static fn (MockCall $call): string => $call->operation, $this->calls);
    }

    private function answer(RequestInterface $request): Response
    {
        $path = $request->getUri()->getPath();
        if (str_ends_with($path, '/protocol/openid-connect/token')) {
            parse_str((string) $request->getBody(), $form);
            $clientId = is_string($form['client_id'] ?? null) ? $form['client_id'] : '';
            $this->logins[] = $clientId;
            $token = ['access_token' => sprintf('token-for-%s-%d', $clientId, count($this->logins)), 'token_type' => 'Bearer', 'expires_in' => 300];
            if ($this->scopes !== null) {
                $token['scope'] = $this->scopes;
            }
            return Fake::json(200, $token);
        }
        $operation = 'unknown ' . $request->getMethod() . ' ' . $path;
        foreach (self::ROUTES as [$method, $pattern, $name]) {
            if ($method === $request->getMethod() && preg_match($pattern, $path) === 1) {
                $operation = $name;
            }
        }
        $headers = [];
        foreach ($request->getHeaders() as $name => $values) {
            $headers[strtolower($name)] = implode(', ', $values);
        }
        $text = (string) $request->getBody();
        $call = new MockCall($operation, $request->getMethod(), $path, self::query($request->getUri()->getQuery()),
            $text === '' ? null : json_decode($text, true, 512, JSON_THROW_ON_ERROR), $headers);
        $this->calls[] = $call;
        $answer = $this->answers[$operation] ?? null;
        if ($answer === null) {
            return Fake::json(501, ['title' => 'No answer for ' . $operation . ' in this test']);
        }
        [$status, $body] = $answer($call);
        return Fake::json($status, $body);
    }

    /** @return array<string, list<string>> */
    private static function query(string $query): array
    {
        $values = [];
        foreach ($query === '' ? [] : explode('&', $query) as $pair) {
            [$key, $value] = array_pad(explode('=', $pair, 2), 2, '');
            $values[rawurldecode($key)][] = rawurldecode($value);
        }
        return $values;
    }
}
