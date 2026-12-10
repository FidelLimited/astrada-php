<?php

declare(strict_types=1);

namespace Astrada\Tests;

use Astrada\Banking\Model\BankLinkLinks;
use Astrada\Banking\ObjectSerializer as BankingSerializer;
use Astrada\Model\Link;
use Astrada\Model\TransactionMessage;
use Astrada\ObjectSerializer;
use Astrada\Tests\Support\Cookbook;
use Astrada\Tests\Support\MockApi;
use PHPUnit\Framework\TestCase;

/**
 * A HAL link sent as a bare path ("/x/1") instead of {"href": "/x/1"} is read as its href, as the
 * TypeScript, Python and Java SDKs read it. GET /transaction-messages/{id} has sent `_links.self`
 * that way (tests/fixtures/recorded/GET_transaction-messages_id.200.json).
 */
final class BareLinkTest extends TestCase
{
    public function testTheRecordedMessagesSelfLinkHasItsHref(): void
    {
        $api = new MockApi();
        $api->respond('getTransactionMessage', 200, Cookbook::recorded('GET_transaction-messages_id.200.json'));
        $message = $api->client->transactionMessages->get('00000000-0000-4000-8000-000000000144');
        self::assertSame('/transaction-messages/00000000-0000-4000-8000-000000000144', $message->getLinks()?->getSelf()?->getHref());
    }

    public function testABarePathAnAbsoluteUrlAndAListOfThem(): void
    {
        $json = json_decode((string) json_encode(['_links' => [
            'self' => 'https://api.example/transaction-messages/a',
        ]]));
        $message = ObjectSerializer::deserialize($json, '\Astrada\Model\TransactionMessage');
        self::assertInstanceOf(TransactionMessage::class, $message);
        self::assertSame('https://api.example/transaction-messages/a', $message->getLinks()?->getSelf()?->getHref());

        $links = ObjectSerializer::deserialize(['/transaction-messages/a', (object) ['href' => '/transaction-messages/b']], '\Astrada\Model\Link[]');
        self::assertIsArray($links);
        self::assertSame(['/transaction-messages/a', '/transaction-messages/b'],
            array_map(static fn (Link $link): ?string => $link->getHref(), $links));
    }

    public function testJsonTextIsStillDecoded(): void
    {
        $link = ObjectSerializer::deserialize('{"href": "/x/1"}', '\Astrada\Model\Link');
        self::assertInstanceOf(Link::class, $link);
        self::assertSame('/x/1', $link->getHref());
    }

    public function testTheBankingApiReadsThemToo(): void
    {
        $links = BankingSerializer::deserialize((object) ['self' => '/bank-links/1'], '\Astrada\Banking\Model\BankLinkLinks');
        self::assertInstanceOf(BankLinkLinks::class, $links);
        self::assertSame('/bank-links/1', $links->getSelf()?->getHref());
    }
}
