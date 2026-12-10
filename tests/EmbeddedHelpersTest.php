<?php

declare(strict_types=1);

namespace Astrada\Tests;

use Astrada\Exceptions\NotFoundException;
use Astrada\Expanded;
use Astrada\Model;
use Astrada\ObjectSerializer;
use Astrada\Resources\Transactions;
use Astrada\Tests\Support\Cookbook;
use Astrada\Tests\Support\MockApi;
use Astrada\Tests\Support\MockCall;
use Astrada\Webhook\TransactionWebhookMessage;
use Astrada\Webhook\Webhooks;
use PHPUnit\Framework\TestCase;

/**
 * The helpers over `_links` and `_embedded`: Transactions::messageIds(),
 * $client->transactions->messages(), Expanded::of(), WebhookEvent::$messages, and the note on the
 * *ListEmbedded classes.
 */
final class EmbeddedHelpersTest extends TestCase
{
    private const M1 = '00000000-0000-4000-8000-0000000000d1';
    private const M2 = '00000000-0000-4000-8000-0000000000d2';
    private const M3 = '00000000-0000-4000-8000-0000000000d3';
    private const M4 = '00000000-0000-4000-8000-0000000000d4';
    private const TS = 1733300000;

    public function testMessageIdsReadTheLastPathSegmentOfEachLinkInLinkOrder(): void
    {
        $transaction = self::transactionWithLinks([
            new Model\Link(['href' => '/transaction-messages/' . self::M2]),
            new Model\Link(['href' => 'https://api.astrada.co/transaction-messages/' . self::M1]),
            new Model\Link(['href' => 'https://api.astrada.co/transaction-messages/' . self::M3 . '/?a=1#b']),
            new Model\Link(['href' => '/transaction-messages/' . self::M4 . '#top']),
        ]);
        self::assertSame([self::M2, self::M1, self::M3, self::M4], Transactions::messageIds($transaction));
    }

    public function testMessageIdsSkipALinkWithNoId(): void
    {
        $transaction = self::transactionWithLinks([
            new Model\Link(['href' => '/transaction-messages/' . self::M1]),
            new Model\Link([]),
            new Model\Link(['href' => '']),
            new Model\Link(['href' => '/']),
            new Model\Link(['href' => 'https://api.astrada.co']),
            new Model\Link(['href' => 'https://api.astrada.co/?x=1']),
            new Model\Link(['href' => '/transaction-messages/' . self::M2]),
        ]);
        self::assertSame([self::M1, self::M2], Transactions::messageIds($transaction));
    }

    public function testMessageIdsIgnoreATrailingSlashAndPercentDecode(): void
    {
        $transaction = self::transactionWithLinks([
            new Model\Link(['href' => '/transaction-messages/m-1/']),
            new Model\Link(['href' => '/transaction-messages/m%203']),
            new Model\Link(['href' => '/transaction-messages/']),
            new Model\Link(['href' => 'https://api.astrada.co/transaction-messages//']),
            new Model\Link(['href' => '//api.astrada.co']),
            new Model\Link(['href' => '//api.astrada.co/transaction-messages/m-4']),
        ]);
        // A path that ends at the collection itself has no id, nor does a host alone.
        self::assertSame(['m-1', 'm 3', 'm-4'], Transactions::messageIds($transaction));
    }

    public function testMessageIdsReadALinkGivenAsABareString(): void
    {
        // A link the serializer leaves as the string the API sent is read as its href.
        $links = new Model\TransactionLinks();
        $links->setMessages(['/transaction-messages/' . self::M1, 'https://api.astrada.co/transaction-messages/' . self::M2, '']);
        $transaction = new Model\Transaction(['links' => $links]);
        self::assertSame([self::M1, self::M2], Transactions::messageIds($transaction));
    }

    public function testMessageIdsOfATransactionWithNoMessageLinks(): void
    {
        self::assertSame([], Transactions::messageIds(new Model\Transaction()));
        self::assertSame([], Transactions::messageIds(new Model\Transaction(['links' => new Model\TransactionLinks()])));
        self::assertSame([], Transactions::messageIds(self::transactionWithLinks([])));
    }

    public function testMessageIdsFromAReadTransaction(): void
    {
        $api = new MockApi();
        $api->respond('listTransactions', 200, Cookbook::page('transactions', [
            Cookbook::transaction(['_links' => ['messages' => [
                ['href' => '/transaction-messages/' . self::M1], ['href' => 'https://api.astrada.co/transaction-messages/' . self::M2],
            ]]]),
        ]));
        $transaction = $api->client->transactions->list()->items[0];
        self::assertSame([self::M1, self::M2], Transactions::messageIds($transaction));
    }

    public function testMessagesReadsEachIdOnceInLinkOrderAndSortsByCreatedDateTime(): void
    {
        $api = self::messagesApi([
            self::M1 => '2026-11-29T05:00:00.000Z',
            self::M2 => '2026-11-28T03:26:10.145Z',
            self::M3 => '2026-11-28T03:26:10.145Z', // the same time as M2: keeps its link order
        ]);
        $transaction = self::transactionWithIds([self::M1, self::M2, self::M3]);
        $messages = $api->client->transactions->messages($transaction);
        self::assertSame([self::M2, self::M3, self::M1], array_map(static fn (Model\TransactionMessage $m): ?string => $m->getId(), $messages));
        self::assertSame([self::M1, self::M2, self::M3], self::fetched($api));
        self::assertSame(['getTransactionMessage', 'getTransactionMessage', 'getTransactionMessage'], $api->operations());
    }

    public function testAMessageWithoutAReadableTimeGoesLast(): void
    {
        $api = self::messagesApi([
            self::M1 => null, // no createdDateTime
            self::M2 => null,
            self::M3 => '2026-11-29T05:00:00.000Z',
            self::M4 => '2026-11-27T01:00:00.000Z',
        ]);
        $messages = $api->client->transactions->messages(self::transactionWithIds([self::M1, self::M2, self::M3, self::M4]));
        // The two without a time keep their link order after the others.
        self::assertSame([self::M4, self::M3, self::M1, self::M2], array_map(static fn (Model\TransactionMessage $m): ?string => $m->getId(), $messages));
    }

    public function testMessagesOfATransactionWithoutMessagesMakesNoCall(): void
    {
        $api = new MockApi();
        self::assertSame([], $api->client->transactions->messages(self::transactionWithIds([])));
        self::assertSame([], $api->operations());
    }

    public function testAnErrorFromAReadIsThrownAsItIs(): void
    {
        $api = new MockApi();
        $api->respond('getTransactionMessage', handler: static fn (MockCall $call): array => basename($call->path) === self::M2
            ? [404, ['title' => 'Not Found', 'detail' => 'No such transaction message']]
            : [200, array_replace(Cookbook::recorded('GET_transaction-messages_id.200.json'), ['id' => basename($call->path)])]);
        try {
            $api->client->transactions->messages(self::transactionWithIds([self::M1, self::M2, self::M3]));
            self::fail('expected the 404 to be thrown');
        } catch (NotFoundException $e) {
            self::assertStringContainsString('No such transaction message', $e->getMessage());
        }
        // It stops at the failed read.
        self::assertSame([self::M1, self::M2], self::fetched($api));
    }

    public function testMessagesSendsTheCorrelationIdOnEachRead(): void
    {
        $api = self::messagesApi([self::M1 => '2026-11-29T05:00:00.000Z', self::M2 => '2026-11-28T05:00:00.000Z']);
        $api->client->transactions->messages(self::transactionWithIds([self::M1, self::M2]), correlationId: 'trace-1');
        self::assertSame(['trace-1', 'trace-1'], array_map(static fn (MockCall $call): ?string => $call->headers['x-correlation-id'] ?? null, $api->calls));
    }

    public function testExpandedResourcesOfATransaction(): void
    {
        $transaction = self::read(Cookbook::recorded('GET_transactions_id.200.json'), Model\Transaction::class);
        $expanded = Expanded::of($transaction);
        self::assertInstanceOf(Model\TransactionEmbedded::class, $expanded);
        self::assertInstanceOf(Model\Card::class, $expanded->getCard());
        self::assertSame('1234', $expanded->getCard()->getLast4digits());
        self::assertInstanceOf(Model\CardSubscription::class, $expanded->getCardSubscription());
        self::assertSame('active', $expanded->getCardSubscription()->getState());
        self::assertInstanceOf(Model\Cardholder::class, $expanded->getCardholder());
    }

    public function testAKeyThatWasNotAskedForIsNull(): void
    {
        $body = Cookbook::recorded('GET_transactions_id.200.json');
        unset($body['_embedded']['cardholder'], $body['_embedded']['cardSubscription']);
        $expanded = Expanded::of(self::read($body, Model\Transaction::class));
        self::assertNotNull($expanded->getCard());
        self::assertNull($expanded->getCardSubscription());
        self::assertNull($expanded->getCardholder());
    }

    public function testAResourceWithoutEmbeddedGivesAnEmptyOne(): void
    {
        $expanded = Expanded::of(self::read(Cookbook::transaction(), Model\Transaction::class));
        self::assertInstanceOf(Model\TransactionEmbedded::class, $expanded);
        self::assertNull($expanded->getCard());
        self::assertNull($expanded->getCardSubscription());
        self::assertNull($expanded->getCardholder());

        $card = Expanded::of(new Model\Card());
        self::assertInstanceOf(Model\CardEmbedded::class, $card);
        self::assertNull($card->getCardholder());

        $subscription = Expanded::of(new Model\CardSubscription());
        self::assertInstanceOf(Model\CardSubscriptionEmbedded::class, $subscription);
        self::assertNull($subscription->getCard());
        self::assertNull($subscription->getCardholder());
    }

    public function testExpandedResourcesOfACardSubscriptionAndACard(): void
    {
        $recorded = Cookbook::recorded('GET_transactions_id.200.json')['_embedded'];
        $subscription = self::read(array_replace($recorded['cardSubscription'], ['_embedded' => ['card' => $recorded['card']]]),
            Model\CardSubscription::class);
        self::assertSame('1234', Expanded::of($subscription)->getCard()?->getLast4digits());
        self::assertNull(Expanded::of($subscription)->getCardholder());

        $card = self::read(array_replace($recorded['card'], ['_embedded' => ['cardholder' => $recorded['cardholder']]]), Model\Card::class);
        self::assertInstanceOf(Model\Cardholder::class, Expanded::of($card)->getCardholder());
    }

    public function testATransactionWebhookWithMessages(): void
    {
        foreach (['transaction.created', 'transaction.updated'] as $type) {
            $event = self::deliver($type, Cookbook::transaction(['_embedded' => ['messages' => [
                ['id' => self::M1, 'messageType' => 'AUTH_REQU', 'network' => 'VISA', 'dateTime' => '2026-12-01T10:00:00Z'],
                ['id' => self::M2, 'messageType' => 'FINL_ADVC'],
            ]]]));
            self::assertContainsOnlyInstancesOf(TransactionWebhookMessage::class, $event->messages);
            self::assertSame([self::M1, self::M2], array_map(static fn (TransactionWebhookMessage $m): ?string => $m->id, $event->messages), $type);
            self::assertSame('AUTH_REQU', $event->messages[0]->messageType);
            self::assertSame('2026-12-01T10:00:00+00:00', $event->messages[0]->dateTime?->format(DATE_ATOM));
        }
    }

    public function testATransactionWebhookWithoutMessages(): void
    {
        self::assertSame([], self::deliver('transaction.created', Cookbook::transaction())->messages);
        self::assertSame([], self::deliver('transaction.updated', Cookbook::transaction(['_embedded' => []]))->messages);
        self::assertSame([], self::deliver('transaction.updated', Cookbook::transaction(['_embedded' => ['messages' => []]]))->messages);
    }

    public function testMessagesThatDoNotFitGiveAnEmptyListNotAnException(): void
    {
        // Messages that are not a list, and a message that is not an object.
        $event = self::deliver('transaction.created', Cookbook::transaction(['_embedded' => ['messages' => ['id' => self::M1]]]));
        self::assertSame([], $event->messages);
        // Messages that are not a list are not read at all, so none is listed as unreadable.
        self::assertSame([], $event->unreadableMessages);
        $event = self::deliver('transaction.created', Cookbook::transaction(['_embedded' => ['messages' => ['text']]]));
        self::assertSame([], $event->messages);
        self::assertSame(['text'], $event->unreadableMessages);
    }

    public function testOtherEventTypesHaveNoMessages(): void
    {
        $body = Cookbook::recorded('GET_transaction-messages_id.200.json');
        $event = self::deliver('transactionmessage.created', array_replace($body, [
            '_embedded' => ['messages' => [['id' => self::M1]]],
        ]));
        self::assertSame([], $event->messages);
    }

    public function testTheListWrappersAreKeptAndSayWhatTheyAre(): void
    {
        // Every *ListEmbedded class there is, so a list resource the spec adds later is checked too.
        $files = glob(__DIR__ . '/../src/Model/*ListEmbedded.php') ?: [];
        self::assertNotSame([], $files);
        foreach ($files as $file) {
            $class = 'Astrada\\Model\\' . basename($file, '.php');
            self::assertTrue(class_exists($class), $class);
            $doc = (string) (new \ReflectionClass($class))->getDocComment();
            self::assertStringContainsString('The raw response shape that the list calls unwrap', $doc, $class);
        }
        foreach ([Model\CardEmbedded::class, Model\TransactionEmbedded::class, Model\CardSubscriptionEmbedded::class] as $class) {
            $doc = (string) (new \ReflectionClass($class))->getDocComment();
            self::assertStringNotContainsString('The raw response shape', $doc, $class);
        }
    }

    /** @param list<mixed> $links */
    private static function transactionWithLinks(array $links): Model\Transaction
    {
        return new Model\Transaction(['links' => new Model\TransactionLinks(['messages' => $links])]);
    }

    /** @param list<string> $ids */
    private static function transactionWithIds(array $ids): Model\Transaction
    {
        return self::read(Cookbook::transaction(['_links' => ['messages' => array_map(
            static fn (string $id): array => ['href' => '/transaction-messages/' . $id], $ids)]]), Model\Transaction::class);
    }

    /** @param array<string, string|null> $createdAt the createdDateTime of each message (null: left out) */
    private static function messagesApi(array $createdAt): MockApi
    {
        $api = new MockApi();
        $api->respond('getTransactionMessage', handler: static function (MockCall $call) use ($createdAt): array {
            $id = basename($call->path);
            $body = array_replace(Cookbook::recorded('GET_transaction-messages_id.200.json'), ['id' => $id]);
            unset($body['createdDateTime']);
            if ($createdAt[$id] !== null) {
                $body['createdDateTime'] = $createdAt[$id];
            }
            return [200, $body];
        });
        return $api;
    }

    /** @return list<string> the message id of each read, in order */
    private static function fetched(MockApi $api): array
    {
        return array_values(array_map(static fn (MockCall $call): string => basename($call->path),
            array_filter($api->calls, static fn (MockCall $call): bool => $call->operation === 'getTransactionMessage')));
    }

    /**
     * @template T of object
     * @param array<string, mixed> $body
     * @param class-string<T> $class
     * @return T
     */
    private static function read(array $body, string $class): object
    {
        $model = ObjectSerializer::deserialize(json_decode((string) json_encode($body)), '\\' . $class);
        self::assertInstanceOf($class, $model);
        return $model;
    }

    /** @param array<string, mixed> $body */
    private static function deliver(string $type, array $body): \Astrada\Webhook\WebhookEvent
    {
        $raw = json_encode($body, JSON_THROW_ON_ERROR);
        $headers = Webhooks::signTestWebhook(Cookbook::secret(), $raw, $type, 'msg_1', self::TS);
        return Webhooks::verify($raw, $headers, Cookbook::secret(), now: self::TS);
    }
}
