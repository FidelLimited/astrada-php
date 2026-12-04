<?php

declare(strict_types=1);

namespace Astrada\Tests;

use Astrada\Enums\EventType;
use Astrada\Exceptions\WebhookEventTypeMismatchException;
use Astrada\Exceptions\WebhookNotJsonException;
use Astrada\Exceptions\WebhookPayloadException;
use Astrada\Exceptions\WebhookVerificationException;
use Astrada\Model;
use Astrada\Webhook\Base64;
use Astrada\Webhook\WebhookEvent;
use Astrada\Webhook\WebhookHandler;
use Astrada\Webhook\Webhooks;
use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WebhookTest extends TestCase
{
    // Made-up secrets, built from fixed bytes so that no secret-looking literal is exported.
    private const SECRET_BYTES = "\x01\x23\x45\x67\x89\xab\xcd\xef\x10\x32\x54\x76\x98\xba\xdc\xfe";
    private const TS = 1733300000;

    private static function secret(): string
    {
        return 'whsec_' . base64_encode(self::SECRET_BYTES . self::SECRET_BYTES);
    }

    /** The secrets the Python vectors name: the bytes 0 to 31, and 1 to 32. */
    private static function vectorSecret(string $name): string
    {
        $first = $name === 'SECRET' ? 0 : 1;
        return 'whsec_' . base64_encode(implode('', array_map('chr', range($first, $first + 31))));
    }

    /** @return array<string, mixed> */
    private static function vectors(): array
    {
        return json_decode((string) file_get_contents(__DIR__ . '/fixtures/python-webhook-vectors.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    /** @return array<string, array{0: array<string, mixed>}> */
    public static function pythonCases(): array
    {
        $cases = [];
        foreach (self::vectors()['cases'] as $case) {
            $cases[$case['name']] = [$case];
        }
        return $cases;
    }

    /** @param array<string, mixed> $case */
    #[DataProvider('pythonCases')]
    public function testSameVerdictAsThePythonSdk(array $case): void
    {
        $expect = $case['expect'];
        try {
            $event = Webhooks::verify($case['payload'], $case['headers'], self::vectorSecret($case['secret']), now: $case['now']);
            self::assertTrue($expect['ok'], 'Python refused it: ' . ($expect['message'] ?? ''));
            self::assertSame($expect['id'], $event->id);
            self::assertSame($expect['type'], $event->type);
            self::assertSame($expect['timestamp'], $event->timestamp);
            self::assertSame($expect['unreadable'], $event->unreadable);
        } catch (WebhookVerificationException $e) {
            self::assertFalse($expect['ok'], 'Python accepted it; PHP said: ' . $e->getMessage());
            // Python's ...Error is PHP's ...Exception.
            self::assertSame(preg_replace('/Error$/', 'Exception', $expect['error']), (new \ReflectionClass($e))->getShortName());
            self::assertSame($expect['message'], $e->getMessage());
        }
    }

    public function testBase64RulesMatchPython(): void
    {
        foreach (self::vectors()['base64'] as $row) {
            $strict = Base64::strict($row['value']);
            $lenient = Base64::lenient($row['value']);
            self::assertSame($row['strict'], $strict === null ? null : bin2hex($strict), 'strict ' . json_encode($row['value']));
            self::assertSame($row['lenient'], $lenient === null ? null : bin2hex($lenient), 'lenient ' . json_encode($row['value']));
        }
    }

    public function testValidDeliveryIsTyped(): void
    {
        $body = json_encode([
            '_links' => ['self' => ['href' => '/transactions/0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10']],
            'id' => '0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10',
            '_embedded' => ['messages' => [
                ['id' => '1f0e9d8c-7b6a-4f5e-8d4c-3b2a1f0e9d8c', 'messageType' => 'AUTHORIZATION', 'dateTime' => '2026-12-01T10:00:00'],
                ['id' => 'not-a-uuid'],
            ]],
        ], JSON_THROW_ON_ERROR);
        $headers = Webhooks::signTestWebhook(self::secret(), $body, 'transaction.created', 'msg_1', self::TS);
        $event = Webhooks::verify($body, $headers, self::secret(), now: self::TS);
        self::assertSame('msg_1', $event->id);
        self::assertSame('transaction.created', $event->type);
        self::assertInstanceOf(Model\Transaction::class, $event->data);
        self::assertSame('0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10', $event->data->getId());
        self::assertCount(1, $event->messages);
        self::assertSame('AUTHORIZATION', $event->messages[0]->messageType);
        self::assertSame([['id' => 'not-a-uuid']], $event->unreadableMessages);
        self::assertFalse($event->unreadable);
    }

    public function testBadSignature(): void
    {
        $headers = Webhooks::signTestWebhook(self::secret(), '{"a":1}', null, 'msg_1', self::TS);
        $this->expectException(WebhookVerificationException::class);
        $this->expectExceptionMessage('No matching webhook signature');
        Webhooks::verify('{"a":2}', $headers, self::secret(), now: self::TS);
    }

    public function testStaleTimestamp(): void
    {
        $headers = Webhooks::signTestWebhook(self::secret(), '{"a":1}', null, 'msg_1', self::TS);
        $this->expectException(WebhookVerificationException::class);
        $this->expectExceptionMessage('The webhook timestamp is outside the accepted window');
        Webhooks::verify('{"a":1}', $headers, self::secret(), now: self::TS + 301);
    }

    public function testCustomTolerance(): void
    {
        $headers = Webhooks::signTestWebhook(self::secret(), '{"a":1}', null, 'msg_1', self::TS);
        Webhooks::verify('{"a":1}', $headers, self::secret(), 600, self::TS + 500);
        $this->expectException(WebhookVerificationException::class);
        Webhooks::verify('{"a":1}', $headers, self::secret(), 10, self::TS + 11);
    }

    public function testSecretThatIsNotBase64(): void
    {
        $headers = Webhooks::signTestWebhook(self::secret(), '{}', null, 'msg_1', self::TS);
        $this->expectExceptionMessage('The webhook secret is not base64');
        Webhooks::verify('{}', $headers, 'whsec_not base64!', now: self::TS);
    }

    public function testPsr7RequestHeadersAndBody(): void
    {
        $body = '{"bankLinkId":"bl_1","bankAccounts":[]}';
        $headers = Webhooks::signTestWebhook(self::secret(), $body, 'banklink.completed', 'msg_9', self::TS);
        $request = new ServerRequest('POST', '/astrada/webhooks', $headers, $body);
        $event = Webhooks::verifyRequest($request, self::secret(), now: self::TS);
        self::assertSame(['bankLinkId' => 'bl_1', 'bankAccounts' => []], $event->data);
        self::assertSame($body, (string) $request->getBody(), 'the body can still be read');
    }

    public function testHandlerDispatchesByType(): void
    {
        $seen = [];
        $handler = (new WebhookHandler(self::secret()))
            ->on(EventType::BANK_LINK_COMPLETED, function (WebhookEvent $e) use (&$seen): void {
                $seen[] = 'typed:' . $e->id;
            })
            ->on('*', function (WebhookEvent $e) use (&$seen): void {
                $seen[] = 'all:' . $e->id;
            })
            ->on('transaction.created', function () use (&$seen): void {
                $seen[] = 'wrong';
            });
        $body = '{"bankLinkId":"bl_1","bankAccounts":[]}';
        $handler->handle($body, Webhooks::signTestWebhook(self::secret(), $body, 'banklink.completed', 'msg_1', self::TS), self::TS);
        self::assertSame(['typed:msg_1', 'all:msg_1'], $seen);
    }

    public function testUnreadableBodyReachesOnlyTheCatchAllThenRaises(): void
    {
        $seen = [];
        $handler = (new WebhookHandler(self::secret()))
            ->on('transaction.created', function () use (&$seen): void {
                $seen[] = 'typed';
            })
            ->on('*', function (WebhookEvent $e) use (&$seen): void {
                $seen[] = $e->unreadable ? 'unreadable' : 'readable';
            });
        $body = '{"_links":{"self":{"href":"/transactions/x"}},"createdAt":"not a date"}';
        try {
            $handler->handle($body, Webhooks::signTestWebhook(self::secret(), $body, 'transaction.created', 'msg_1', self::TS), self::TS);
            self::fail('expected WebhookPayloadException');
        } catch (WebhookPayloadException $e) {
            self::assertTrue($e->getEvent()->unreadable);
            self::assertNotSame('', $e->getProblem());
        }
        self::assertSame(['unreadable'], $seen);
    }

    public function testNotJsonIsKeptAsReceived(): void
    {
        $headers = Webhooks::signTestWebhook(self::secret(), 'not json', 'transaction.created', 'msg_1', self::TS);
        try {
            Webhooks::verify('not json', $headers, self::secret(), now: self::TS);
            self::fail('expected WebhookNotJsonException');
        } catch (WebhookNotJsonException $e) {
            self::assertSame('not json', $e->getEvent()->raw);
            self::assertTrue($e->getEvent()->unreadable);
        }
    }

    public function testTypeMismatch(): void
    {
        $body = '{"bankLinkId":"bl_1","bankAccounts":[]}';
        $headers = Webhooks::signTestWebhook(self::secret(), $body, 'transaction.created', 'msg_1', self::TS);
        try {
            Webhooks::verify($body, $headers, self::secret(), now: self::TS);
            self::fail('expected WebhookEventTypeMismatchException');
        } catch (WebhookEventTypeMismatchException $e) {
            self::assertSame('transaction.created', $e->getEventType());
            self::assertNull($e->getSignedEventType());
        }
    }

    public function testParseStored(): void
    {
        $body = '{"_links":{"self":{"href":"/card-subscriptions/1"}},"id":"0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10"}';
        $event = Webhooks::parseStored($body, 'cardsubscription.updated', 'msg_7', '2024-12-04T08:13:20Z');
        self::assertInstanceOf(Model\CardSubscription::class, $event->data);
        self::assertSame(self::TS, $event->timestamp);
        self::assertSame(self::TS, Webhooks::parseStored(json_decode($body, true), 'cardsubscription.updated', 'msg_7', (string) self::TS)->timestamp);
        $this->expectException(\Astrada\Exceptions\ApiValueException::class);
        Webhooks::parseStored($body, 'cardsubscription.updated', 'msg_7', self::TS * 1000);
    }

    public function testEveryEventShape(): void
    {
        $fits = [
            'transactionmessage.created' => ['id' => 'x', 'messageType' => 'CLEARING', 'cardId' => null],
            'transaction.updated' => ['_links' => ['self' => ['href' => 'https://api.astrada.co/transactions/x']]],
            'cardsubscription.created' => ['_links' => ['self' => '/card-subscriptions/x']],
            'cardholder.updated' => ['_links' => ['self' => ['href' => '/cards/x/cardholder']]],
            'banklink.completed' => ['bankLinkId' => 'x', 'bankAccounts' => []],
            'bankaccount.state_changed' => ['bankAccountId' => 'x', 'state' => 'active', 'previousState' => null],
            'banktransaction.created' => ['id' => 'x', 'amount' => 1, 'deletedAt' => null],
            'banktransaction.deleted' => ['id' => 'x', 'deletedAt' => '2026-01-01'],
            'transaction.match.created' => ['matchId' => 'x', 'matches' => [], 'reason' => null],
            'transaction.match.deleted' => ['matchId' => 'x', 'bankTransactionId' => 'y', 'reason' => 'rematch_superseded'],
            'networkbulkfeed.statechanged' => ['_links' => ['self' => ['href' => '/network-bulk-feeds/x']], 'newState' => 'active'],
            'enrichment.merchant.created' => ['merchant' => []],
            'some.future.type' => ['anything' => true],
        ];
        foreach ($fits as $type => $body) {
            self::assertTrue(Webhooks::eventTypeFits($type, $body), $type);
        }
        $refused = [
            'transactionmessage.created' => ['_links' => ['self' => ['href' => '/transactions/x']], 'id' => 'x', 'messageType' => 'C', 'cardId' => null],
            'cardholder.updated' => ['_links' => ['self' => ['href' => '/cards/x/cardholder/extra']]],
            'banktransaction.created' => ['id' => 'x', 'amount' => 1, 'deletedAt' => '2026-01-01'],
            'transaction.match.created' => ['matchId' => 'x', 'matches' => [], 'reason' => 'bank_transaction_retired'],
            'networkbulkfeed.statechanged' => ['_links' => ['self' => ['href' => '/network-bulk-feeds/x']]],
        ];
        foreach ($refused as $type => $body) {
            self::assertFalse(Webhooks::eventTypeFits($type, $body), $type);
        }
    }
}
