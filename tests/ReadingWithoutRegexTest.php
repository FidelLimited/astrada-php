<?php

declare(strict_types=1);

namespace Astrada\Tests;

use Astrada\Exceptions\UnexpectedScopesException;
use Astrada\Http\Sender;
use Astrada\Internal\Params;
use Astrada\Model;
use Astrada\Tests\Support\Fake;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Exception\TransferException;
use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\TestCase;

/** Timeouts, required fields and scopes, read from codes and model data instead of text patterns. */
final class ReadingWithoutRegexTest extends TestCase
{
    public function testATimeoutIsToldByCurlsErrorCodeNotByTheMessage(): void
    {
        $request = new Request('GET', 'https://api.sandbox.astrada.co/x');
        self::assertTrue(Sender::isTimeout(new ConnectException('anything', $request, null, ['errno' => 28])));
        self::assertTrue(Sender::isTimeout(new RequestException('anything', $request, null, null, ['errno' => 28])));
        self::assertTrue(Sender::isTimeout(new ConnectException('Operation timed out', $request)));
        self::assertTrue(Sender::isTimeout(new ConnectException('Connection timed out', $request, null, ['errno' => 7])));
        self::assertFalse(Sender::isTimeout(new ConnectException('Connection refused', $request, null, ['errno' => 7])));
        self::assertTrue(Sender::isTimeout(new ConnectException('cURL error: TIMEOUT', $request)));
        self::assertTrue(Sender::isTimeout(new ConnectException('time out while connecting', $request)));
        self::assertTrue(Sender::isTimeout(new RequestException('read timeout', $request)));
        // Any other transport error is still read from its message, as before.
        self::assertTrue(Sender::isTimeout(new TransferException('Operation timed out after 30001 ms')));
        self::assertFalse(Sender::isTimeout(new TransferException('stream closed')));
        self::assertTrue(Sender::isTimeout(new \RuntimeException('timeout'))); // as on main: any error's message counts
        // No cURL code: a timeout may have reached the API, so it is 'read' (the safe side).
        self::assertSame('read', Sender::kind(new ConnectException('Operation timed out', $request)));
        self::assertSame('connect', Sender::kind(new ConnectException('Connection refused', $request)));
        self::assertSame('read', Sender::kind(new RequestException('Read timed out', $request)));
        self::assertSame('read', Sender::kind(new ConnectException('x', $request, null, ['errno' => 28, 'request_size' => 10])));
        self::assertSame('connect', Sender::kind(new ConnectException('x', $request, null, ['errno' => 28, 'request_size' => 0])));
    }

    public function testRequiredFieldsComeFromTheModelsOwnProperties(): void
    {
        self::assertSame(['name', 'configurations'], Params::requiredFields(Model\SubaccountCreateParams::class));
        self::assertSame([], Params::requiredFields(\stdClass::class));
    }

    public function testScopesAreSplitAtAnyAsciiWhitespace(): void
    {
        $fake = new Fake([Fake::token('sdk-token', 300, " cards:enroll\tsubaccounts:read\n\r cards:read\x0b\x0c")], ['environment' => 'production']);
        self::assertSame('sdk-token', $fake->client->mintSdkAccessToken('sdk-client', 'sdk-secret',
            ['cards:enroll', 'subaccounts:read', 'cards:read']));

        $fake = new Fake([Fake::token('sdk-token', 300, "cards:enroll\t\tbanking:admin  webhooks:write")], ['environment' => 'production']);
        try {
            $fake->client->mintSdkAccessToken('sdk-client', 'sdk-secret', ['cards:enroll']);
            self::fail('expected UnexpectedScopesException');
        } catch (UnexpectedScopesException $e) {
            self::assertSame(['banking:admin', 'webhooks:write'], $e->getExtraScopes());
        }
    }
}
