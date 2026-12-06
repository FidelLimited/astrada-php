<?php

declare(strict_types=1);

namespace Astrada\Tests;

use Astrada\Enums\EventType;
use Astrada\Model;
use Astrada\Webhook\WebhookEvent;
use Astrada\Webhook\WebhookHandler;
use Astrada\Webhook\Webhooks;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** WebhookEvent::payload(): every event type read as its webhook payload model. */
final class WebhookPayloadTest extends TestCase
{
    private const SECRET_BYTES = "\x01\x23\x45\x67\x89\xab\xcd\xef\x10\x32\x54\x76\x98\xba\xdc\xfe";
    private const TS = 1733300000;

    private static function secret(): string
    {
        return 'whsec_' . base64_encode(self::SECRET_BYTES . self::SECRET_BYTES);
    }

    /**
     * The docs sample of each event type. transaction.match.deleted has no docs sample: its body was
     * built from the payload schema, not captured from a delivery (the fixture's _source says so).
     *
     * @return array<string, array<string, mixed>> the sample body of each event type
     */
    private static function samples(): array
    {
        $file = json_decode((string) file_get_contents(__DIR__ . '/fixtures/webhook-payload-samples.json'), true, 512, JSON_THROW_ON_ERROR);
        return $file['events'];
    }

    private static function deliver(string $type, mixed $body): WebhookEvent
    {
        $raw = json_encode($body, JSON_THROW_ON_ERROR);
        return Webhooks::verify($raw, Webhooks::signTestWebhook(self::secret(), $raw, $type, 'msg_' . $type, self::TS), self::secret(), now: self::TS);
    }

    /** @return array<string, array{0: string}> */
    public static function eventTypes(): array
    {
        $cases = [];
        foreach (array_keys(self::samples()) as $type) {
            $cases[$type] = [$type];
        }
        return $cases;
    }

    public function testEveryEventTypeHasAPayloadModelAndASample(): void
    {
        $known = array_map(static fn (EventType $case): string => $case->value, EventType::cases());
        sort($known);
        $mapped = array_keys(Webhooks::PAYLOAD_MODELS);
        sort($mapped);
        self::assertSame($known, $mapped, 'PAYLOAD_MODELS lists every EventType');
        $sampled = array_keys(self::samples());
        sort($sampled);
        self::assertSame($known, $sampled, 'the fixture has a sample for every EventType');
        foreach (Webhooks::EVENT_MODELS as $type => $model) {
            self::assertArrayHasKey($type, Webhooks::PAYLOAD_MODELS);
        }
    }

    #[DataProvider('eventTypes')]
    public function testEverySampleReadsAsItsPayloadModel(string $type): void
    {
        $body = self::samples()[$type];
        $event = self::deliver($type, $body);
        $model = Webhooks::PAYLOAD_MODELS[$type];

        self::assertFalse($event->unreadable);
        $payload = $event->payload();
        self::assertInstanceOf($model, $payload, $event->payloadProblem());
        self::assertSame('', $event->payloadProblem());
        self::assertSame($payload, $event->payload($model), 'typed form, read once');

        // $data is what it was before payload() existed: the resource model, or the parsed JSON.
        $resource = Webhooks::EVENT_MODELS[$type] ?? null;
        if ($resource === null) {
            self::assertSame($body, $event->data);
        } else {
            self::assertInstanceOf($resource, $event->data);
        }
        self::assertSame($body, $event->raw);
    }

    public function testBankLinkCompleted(): void
    {
        $payload = self::deliver('banklink.completed', self::samples()['banklink.completed'])
            ->payload(Model\BankLinkCompletedWebhookPayload::class);
        self::assertNotNull($payload);
        self::assertSame('enrollment_amex_7f2c', $payload->getBankLinkId());
        $accounts = $payload->getBankAccounts();
        self::assertNotNull($accounts);
        self::assertCount(1, $accounts);
        self::assertSame('059d5e6a-cfb1-46e6-ab84-6586582b6b58', $accounts[0]->getId());
        self::assertSame('1005', $accounts[0]->getMask());
        self::assertSame('credit', $accounts[0]->getType());
        self::assertSame(['9e107d9d-372b-4d1a-9f4a-654321abcdef'], $accounts[0]->getCardIds());
        $cards = $accounts[0]->getCards();
        self::assertNotNull($cards);
        self::assertInstanceOf(Model\BankLinkCompletedWebhookPayloadBankAccountCard::class, $cards[0]);
        self::assertSame('1b671a64-40d5-491e-99b0-da01ff1f3341', $cards[0]->getSubscriptionId());
        self::assertSame('bank-feed', $cards[0]->getEnrollmentType());
    }

    public function testBankAccountStateChanged(): void
    {
        $payload = self::deliver('bankaccount.state_changed', self::samples()['bankaccount.state_changed'])
            ->payload(Model\BankAccountStateChangedWebhookPayload::class);
        self::assertNotNull($payload);
        self::assertSame('3a8f2c1d-5e7b-4d9a-b6c8-9f0e1d2a3b4c', $payload->getBankAccountId());
        self::assertSame('auth_required', $payload->getState());
        self::assertSame('active', $payload->getPreviousState());
        self::assertSame('consent_expiring', $payload->getReason());
        self::assertInstanceOf(\DateTime::class, $payload->getExpiresAt());
        self::assertSame('2026-07-09T00:00:00+00:00', $payload->getExpiresAt()->format(DATE_ATOM));
    }

    public function testNetworkBulkFeedStateChanged(): void
    {
        $payload = self::deliver('networkbulkfeed.statechanged', self::samples()['networkbulkfeed.statechanged'])
            ->payload(Model\NetworkBulkFeedWebhookPayload::class);
        self::assertNotNull($payload);
        self::assertSame('884820d4-1b11-4dfd-ab83-988f754712da', $payload->getId());
        self::assertSame('submitted', $payload->getOldState());
        self::assertSame('active', $payload->getNewState());
        self::assertSame('MASTERCARD', $payload->getNetwork());
        self::assertSame('SMARTDATA', $payload->getType());
        self::assertSame('/network-bulk-feeds/884820d4-1b11-4dfd-ab83-988f754712da', $payload->getLinks()?->getSelf()?->getHref());
        self::assertSame('2024-05-02T08:41:43+00:00', $payload->getUpdatedAt()?->format(DATE_ATOM));
    }

    public function testMerchantEnrichmentCreated(): void
    {
        $payload = self::deliver('enrichment.merchant.created', self::samples()['enrichment.merchant.created'])
            ->payload(Model\MerchantEnrichmentWebhookPayload::class);
        self::assertNotNull($payload);
        self::assertSame('6fb8303a-3a91-41d1-a56d-5056cc7e84a9', $payload->getId());
        self::assertSame('Amazon', $payload->getMerchant()?->getName());
        self::assertSame('Online Marketplace', $payload->getMerchant()?->getCategory());
        self::assertSame('New York', $payload->getLocation()?->getCity());
        self::assertSame('10001', $payload->getLocation()?->getPostalCode());
        $links = $payload->getLinks();
        self::assertNotNull($links);
        self::assertSame('/transaction-messages/884820d4-1b11-4dfd-ab83-988f754712da', $links->getMessage()?->getHref());
        self::assertSame('Amazon', $links->getMerchant()?->getTitle());
        self::assertSame('image/png', $links->getMerchantLogo()?->getType());
    }

    public function testTransactionPayloadKeepsTheEmbeddedMessages(): void
    {
        $event = self::deliver('transaction.created', self::samples()['transaction.created']);
        self::assertInstanceOf(Model\Transaction::class, $event->data);
        $payload = $event->payload(Model\TransactionWebhookPayload::class);
        self::assertNotNull($payload);
        self::assertSame($event->data->getId(), $payload->getId());
        $messages = $payload->getEmbedded()?->getMessages();
        self::assertNotNull($messages);
        self::assertCount(count($event->messages), $messages);
        self::assertInstanceOf(Model\TransactionWebhookPayloadMessage::class, $messages[0]);
    }

    public function testAnotherModelClassGivesNull(): void
    {
        $event = self::deliver('banklink.completed', self::samples()['banklink.completed']);
        self::assertNull($event->payload(Model\NetworkBulkFeedWebhookPayload::class));
        self::assertInstanceOf(Model\BankLinkCompletedWebhookPayload::class, $event->payload());
    }

    public function testUnknownEventTypeHasNoPayload(): void
    {
        $event = self::deliver('something.new', ['id' => 'x']);
        self::assertNull($event->payload());
        self::assertSame('this SDK has no payload model for the event type', $event->payloadProblem());
        self::assertSame(['id' => 'x'], $event->data);
    }

    public function testABodyThatDoesNotFitStillReachesTheHandlerAsArrays(): void
    {
        // bankAccounts is a string, not a list: the payload model cannot hold it.
        $body = ['bankLinkId' => 'link_1', 'bankAccounts' => 'not a list'];
        $raw = json_encode($body, JSON_THROW_ON_ERROR);
        $seen = [];
        $handler = (new WebhookHandler(self::secret()))
            ->on(EventType::BANK_LINK_COMPLETED, static function (WebhookEvent $event) use (&$seen): void {
                $seen[] = $event;
            });
        $handler->handle($raw, Webhooks::signTestWebhook(self::secret(), $raw, 'banklink.completed', 'msg_1', self::TS), self::TS);

        self::assertCount(1, $seen);
        self::assertFalse($seen[0]->unreadable, 'payload() does not change which deliveries are unreadable');
        self::assertSame($body, $seen[0]->data);
        self::assertNull($seen[0]->payload());
        self::assertNotSame('', $seen[0]->payloadProblem());
    }

    public function testAListBodyHasNoPayload(): void
    {
        $event = Webhooks::parseStored('[1, 2]', 'banklink.completed', 'msg_1', self::TS);
        self::assertNull($event->payload());
        self::assertSame('the body is not a JSON object', $event->payloadProblem());
    }

    public function testAnEmptyListBodyIsNotAJsonObject(): void
    {
        $fromText = Webhooks::parseStored('[]', 'banklink.completed', 'msg_1', self::TS);
        $verified = self::deliver('banklink.completed', []);
        foreach ([$fromText, $verified] as $event) {
            self::assertNull($event->payload());
            self::assertSame('the body is not a JSON object', $event->payloadProblem());
        }
        // An empty object reads as a model with every field unset.
        $object = Webhooks::parseStored('{}', 'banklink.completed', 'msg_1', self::TS);
        self::assertInstanceOf(Model\BankLinkCompletedWebhookPayload::class, $object->payload());
    }

    public function testAnotherModelClassIsNotAProblem(): void
    {
        $event = self::deliver('banklink.completed', self::samples()['banklink.completed']);
        self::assertNull($event->payload(Model\NetworkBulkFeedWebhookPayload::class));
        self::assertSame('', $event->payloadProblem());
    }

    /**
     * Every field sent as an explicit null, nullable in the spec or not, still reads: the reader
     * skips a null for a field that is not nullable and records it for one that is, so no
     * generated setter throws.
     */
    #[DataProvider('eventTypes')]
    public function testExplicitNullsOnEveryFieldRead(string $type): void
    {
        $model = Webhooks::PAYLOAD_MODELS[$type];
        $body = array_fill_keys(array_values($model::attributeMap()), null);
        // parseStored(): verify() would first refuse most of these bodies for their shape.
        $event = Webhooks::parseStored($body, $type, 'msg_1', self::TS);
        $payload = $event->payload($model);
        self::assertNotNull($payload, $event->payloadProblem());
        foreach ($model::getters() as $property => $getter) {
            self::assertNull($payload->$getter(), $property);
            if ($model::isNullable($property)) {
                self::assertTrue($payload->isNullableSetToNull($property), $property . ' is recorded as sent as null');
            }
        }
    }

    public function testANullPreviousStateReads(): void
    {
        $body = self::samples()['bankaccount.state_changed'];
        $body['previousState'] = null;
        $body['expiresAt'] = null;
        $payload = self::deliver('bankaccount.state_changed', $body)->payload(Model\BankAccountStateChangedWebhookPayload::class);
        self::assertNotNull($payload);
        self::assertNull($payload->getPreviousState());
        self::assertNull($payload->getExpiresAt());
        self::assertSame($body['state'], $payload->getState());
    }

    public function testParseStoredGivesThePayloadToo(): void
    {
        $body = self::samples()['banktransaction.deleted'];
        $fromArray = Webhooks::parseStored($body, 'banktransaction.deleted', 'msg_1', self::TS);
        $fromText = Webhooks::parseStored(json_encode($body, JSON_THROW_ON_ERROR), 'banktransaction.deleted', 'msg_1', self::TS);
        foreach ([$fromArray, $fromText] as $event) {
            $payload = $event->payload(Model\BankTransactionDeletedWebhookPayload::class);
            self::assertNotNull($payload, $event->payloadProblem());
            self::assertSame($body['id'], $payload->getId());
            self::assertSame($body['reason'], $payload->getReason());
        }
    }
}
