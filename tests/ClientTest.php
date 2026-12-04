<?php

declare(strict_types=1);

namespace Astrada\Tests;

use Astrada\Banking\Model\BankLink;
use Astrada\Enums\CardSubscriptionState;
use Astrada\Exceptions\ApiValueException;
use Astrada\Exceptions\SandboxOnlyException;
use Astrada\Model;
use Astrada\Page;
use Astrada\Tests\Support\Fake;
use Astrada\Version;
use PHPUnit\Framework\TestCase;

final class ClientTest extends TestCase
{
    public function testHeadersOnEveryCall(): void
    {
        $fake = new Fake([Fake::token(), Fake::json(200, Fake::subaccount())]);
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        $request = $fake->apiRequests()[0];
        self::assertSame('astrada-php/' . Version::VERSION, $request->getHeaderLine('User-Agent'));
        self::assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $request->getHeaderLine('x-correlation-id'));
        self::assertStringContainsString('json', $request->getHeaderLine('Accept'));
    }

    public function testModelsKeepUnknownEnumValuesAndPlainValueFields(): void
    {
        $fake = new Fake([Fake::token(), Fake::json(200, ['_links' => [], '_embedded' => ['cardSubscriptions' => [
            ['id' => Fake::SUBACCOUNT, 'state' => 'a-state-from-the-future', 'enrollmentType' => 'cardholder-single'],
        ]]])]);
        $page = $fake->client->cardSubscriptions->list(subaccountId: Fake::SUBACCOUNT);
        self::assertCount(1, $page);
        $subscription = $page->items[0];
        self::assertInstanceOf(Model\CardSubscription::class, $subscription);
        self::assertSame('a-state-from-the-future', $subscription->getState());
        self::assertNull(CardSubscriptionState::tryFrom($subscription->getState()));

        $fake = new Fake([Fake::token(), Fake::json(200, Fake::subaccount())]);
        $subaccount = $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertSame(['USA', 'CAN'], $subaccount->getConfigurations()?->getVISA()?->getCountries());

        // The request side takes a country list or "*", sent as given.
        $fake = new Fake([Fake::token(), Fake::json(201, Fake::subaccount())]);
        $fake->client->subaccounts->create(['name' => 'Northwind Travel', 'configurations' => ['VISA' => ['countries' => '*']]]);
        self::assertSame('{"name":"Northwind Travel","configurations":{"VISA":{"countries":"*"}}}', (string) $fake->apiRequests()[0]->getBody());
    }

    public function testLastResponseIsClearedWhenACallGetsNoAnswer(): void
    {
        $request = new \GuzzleHttp\Psr7\Request('GET', 'https://api.sandbox.astrada.co/x');
        $refused = static fn () => new \GuzzleHttp\Exception\ConnectException('Connection refused', $request, null, ['errno' => 7]);
        $fake = new Fake([Fake::token(), Fake::json(200, Fake::subaccount()), $refused(), $refused(), $refused()]);
        $fake->client->subaccounts->get(Fake::SUBACCOUNT);
        self::assertSame(200, $fake->client->lastResponse()?->status);
        try {
            $fake->client->subaccounts->get(Fake::SUBACCOUNT);
            self::fail('expected AstradaConnectionException');
        } catch (\Astrada\Exceptions\AstradaConnectionException) {
        }
        self::assertNull($fake->client->lastResponse());
    }

    public function testCursorPaging(): void
    {
        $fake = new Fake([
            Fake::token(),
            Fake::json(200, ['_embedded' => ['subaccounts' => [Fake::subaccount('00000000-0000-4000-8000-000000000001')]],
                '_links' => ['next' => ['href' => '/subaccounts?cursor=abc&limit=1']]]),
            Fake::json(200, ['_embedded' => ['subaccounts' => [Fake::subaccount('00000000-0000-4000-8000-000000000002')]],
                '_links' => ['self' => ['href' => '/subaccounts?cursor=abc']]]),
        ]);
        $ids = [];
        foreach ($fake->client->subaccounts->listAll(limit: 1, correlationId: 'listing-1') as $subaccount) {
            $ids[] = $subaccount->getId();
        }
        self::assertSame(['00000000-0000-4000-8000-000000000001', '00000000-0000-4000-8000-000000000002'], $ids);
        $api = $fake->apiRequests();
        self::assertSame('limit=1', $api[0]->getUri()->getQuery());
        self::assertSame('cursor=abc&limit=1', $api[1]->getUri()->getQuery());
        self::assertSame('listing-1', $api[1]->getHeaderLine('x-correlation-id'));
    }

    public function testOffsetPaging(): void
    {
        $fake = new Fake([
            Fake::token(),
            Fake::json(200, ['_embedded' => ['cards' => [['id' => Fake::SUBACCOUNT]]], 'totalItems' => 2,
                '_links' => ['next' => ['href' => 'https://api.sandbox.astrada.co/cards?offset=1&limit=1']]]),
        ]);
        $page = $fake->client->cards->list(limit: 1);
        self::assertInstanceOf(Page::class, $page);
        self::assertTrue($page->hasMore);
        self::assertSame('1', $page->nextCursor);
        self::assertSame(2, $page->raw->getTotalItems());
    }

    public function testBankingCursorPaging(): void
    {
        $fake = new Fake([
            Fake::token(),
            Fake::json(200, ['items' => [['id' => 'bl_1']], 'pagination' => ['cursor' => 'c2', 'hasMore' => true]]),
            Fake::json(200, ['items' => [['id' => 'bl_2']], 'pagination' => ['cursor' => null, 'hasMore' => false]]),
        ]);
        $links = iterator_to_array($fake->client->bankLinks->listAll(), false);
        self::assertSame(['bl_1', 'bl_2'], array_map(static fn (BankLink $l) => $l->getId(), $links));
        self::assertSame('cursor=c2', $fake->apiRequests()[1]->getUri()->getQuery());
    }

    public function testPagingStopsWhenTheApiPointsBack(): void
    {
        $page = ['_embedded' => ['subaccounts' => [Fake::subaccount()]], '_links' => ['next' => ['href' => '/subaccounts?cursor=same']]];
        $fake = new Fake([Fake::token(), Fake::json(200, $page), Fake::json(200, $page)]);
        self::assertCount(2, iterator_to_array($fake->client->subaccounts->listAll(), false));
    }

    public function testSandboxCallsAreRefusedOutsideTheSandboxBeforeAnythingIsSent(): void
    {
        $fake = new Fake([], ['environment' => 'production']);
        try {
            $fake->client->sandbox->simulateTransaction(['type' => 'AUTHORIZATION', 'cardId' => Fake::SUBACCOUNT]);
            self::fail('expected SandboxOnlyException');
        } catch (SandboxOnlyException $e) {
            self::assertStringContainsString("environment is 'production'", $e->getMessage());
        }
        try {
            $fake->client->request('POST', '/simulate/transactions', body: []);
            self::fail('expected SandboxOnlyException');
        } catch (SandboxOnlyException) {
        }
        self::assertSame([], $fake->requests(), 'not even the sign-in');
    }

    public function testSandboxBaseUrlMarker(): void
    {
        $fake = new Fake([], ['baseUrl' => 'http://localhost:4010']);
        try {
            $fake->client->sandbox->deleteSubaccount(Fake::SUBACCOUNT);
            self::fail('expected SandboxOnlyException');
        } catch (SandboxOnlyException $e) {
            self::assertStringContainsString('sandboxBaseUrl: true', $e->getMessage());
        }
        $fake = new Fake([Fake::token(), Fake::json(204)], ['baseUrl' => 'http://localhost:4010', 'sandboxBaseUrl' => true]);
        $fake->client->sandbox->deleteSubaccount(Fake::SUBACCOUNT);
        self::assertSame('http://localhost:4010/subaccounts/' . Fake::SUBACCOUNT, (string) $fake->apiRequests()[0]->getUri());

        $fake = new Fake([], ['environment' => 'sandbox', 'baseUrl' => 'https://api.astrada.co', 'sandboxBaseUrl' => true]);
        $this->expectException(SandboxOnlyException::class);
        $fake->client->sandbox->deleteSubaccount(Fake::SUBACCOUNT);
    }

    public function testSimulateBulkFeedFilePicksTheOperation(): void
    {
        $fake = new Fake([Fake::token(), Fake::json(202)]);
        $fake->client->sandbox->simulateBulkFeedFile('smartdata', 'NW-0001', ['cardCount' => 3]);
        $request = $fake->apiRequests()[0];
        self::assertSame('/simulate/ingestion/smartdata', $request->getUri()->getPath());
        $sent = json_decode((string) $request->getBody(), true);
        self::assertSame('NW-0001', $sent['networkReference']);
        self::assertSame(3, $sent['cardCount']);
    }

    public function testRequestForAnEndpointWithoutAMethod(): void
    {
        $fake = new Fake([Fake::token(), Fake::json(200, ['ok' => true]), Fake::json(204)]);
        $result = $fake->client->request('GET', '/subaccounts/./x/../', query: ['state' => ['active', 'pending'], 'skip' => null, 'flag' => true]);
        self::assertSame(['ok' => true], $result);
        $request = $fake->apiRequests()[0];
        self::assertSame('/subaccounts', $request->getUri()->getPath());
        self::assertSame('state=active&state=pending&flag=true', $request->getUri()->getQuery());
        self::assertNull($fake->client->request('DELETE', '/webhooks/' . Fake::SUBACCOUNT));
    }

    public function testRequestCreatesGetAnIdempotencyKey(): void
    {
        $fake = new Fake([Fake::token(), Fake::json(503), Fake::json(201, ['id' => 'x'])]);
        $fake->client->request('POST', '/webhooks', body: ['url' => 'https://northwind.example/hook']);
        $api = $fake->apiRequests();
        self::assertCount(2, $api);
        self::assertNotSame('', $api[0]->getHeaderLine('Idempotency-Key'));
        self::assertSame($api[0]->getHeaderLine('Idempotency-Key'), $api[1]->getHeaderLine('Idempotency-Key'));
    }

    public function testRequestPathRule(): void
    {
        $fake = new Fake();
        foreach (['subaccounts', '/a b', '/a?b', '/a#b', '/a\\b', '/a%2fb', '/a%zz', '/a%2E%2E'] as $path) {
            try {
                $fake->client->request('GET', $path);
                self::fail('expected ApiValueException for ' . $path);
            } catch (ApiValueException) {
            }
        }
        self::assertSame([], $fake->requests());
    }
}
