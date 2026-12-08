<?php

declare(strict_types=1);

namespace Astrada\Tests\Support;

use Astrada\Client;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;

/**
 * Runs the reference samples (examples/reference): the `new \Astrada\Client(` in each is made here
 * instead, over a stand-in API that signs in by itself and answers every API call with $answer.
 * Nothing goes over the network.
 */
final class ReferenceStandIn
{
    /** @var array{0: int, 1: mixed} the status and JSON body of the answer to each API call */
    public static array $answer = [200, null];
    /** @var list<RequestInterface> the API calls, in order (not the sign-ins) */
    public static array $requests = [];
    /** @var list<string> the client id of each sign-in */
    public static array $logins = [];

    public static function reset(int $status, mixed $body): void
    {
        self::$answer = [$status, $body];
        self::$requests = [];
        self::$logins = [];
    }

    public static function client(mixed ...$arguments): Client
    {
        $arguments['handler'] = [self::class, 'answer'];
        $arguments['retries'] = 0;
        $arguments['sleep'] = static function (float $seconds): void {
        };
        return new Client(...$arguments);
    }

    /** @param array<string, mixed> $options */
    public static function answer(RequestInterface $request, array $options): PromiseInterface
    {
        if (str_ends_with($request->getUri()->getPath(), '/protocol/openid-connect/token')) {
            parse_str((string) $request->getBody(), $form);
            self::$logins[] = is_string($form['client_id'] ?? null) ? $form['client_id'] : '';
            return Create::promiseFor(Fake::json(200, ['access_token' => 'reference-token', 'token_type' => 'Bearer', 'expires_in' => 300]));
        }
        self::$requests[] = $request;
        [$status, $body] = self::$answer;
        return Create::promiseFor(new Response($status, $body === null ? [] : ['Content-Type' => 'application/json'],
            $body === null ? '' : json_encode($body, JSON_THROW_ON_ERROR)));
    }
}
