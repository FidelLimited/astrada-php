<?php

declare(strict_types=1);

namespace Astrada\Tests;

use Astrada\Internal\SentDateTime;
use Astrada\Model\TransactionMessage;
use Astrada\ObjectSerializer;
use Astrada\Tests\Support\Cookbook;
use Astrada\Tests\Support\MockApi;
use Astrada\TransactionDateTime;
use Astrada\Webhook\TransactionWebhookMessage;
use Astrada\Webhook\Webhooks;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A date-time sent with or without a UTC offset (the API marks such fields `x-offset-optional`):
 * Mastercard sends a transaction message's dateTime as the merchant's local time with no offset.
 * The same cases as the TypeScript and Java SDKs' TransactionDateTime tests.
 */
final class TransactionDateTimeTest extends TestCase
{
    private string $zone;

    protected function setUp(): void
    {
        $this->zone = date_default_timezone_get();
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->zone);
    }

    public function testAValueWithNoOffsetIsAWallClockTimeNotAMoment(): void
    {
        $when = TransactionDateTime::parse('2026-11-28T03:26:08');
        self::assertTrue($when->isParsed());
        self::assertFalse($when->hasOffset());
        self::assertNull($when->offset());
        self::assertNull($when->toDateTimeImmutable());
        self::assertSame('2026-11-28T03:26:08', $when->raw);
        self::assertSame('2026-11-28 03:26:08', $when->localDateTime()->format('Y-m-d H:i:s'));
        // When you know the merchant's zone, the wall-clock time becomes a moment.
        self::assertSame('2026-11-28T09:26:08+00:00',
            $when->atOffset(new \DateTimeZone('-06:00'))->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM));
        self::assertSame('2026-11-28T03:26:08-06:00', $when->atOffset(new \DateTimeZone('America/Chicago'))->format(DATE_ATOM));
    }

    public function testAValueInUtcIsAnExactMoment(): void
    {
        $when = TransactionDateTime::parse('2026-11-28T03:26:10.145Z');
        self::assertTrue($when->hasOffset());
        self::assertSame('UTC', $when->offset()?->getName());
        self::assertSame('2026-11-28T03:26:10.145+00:00', $when->toDateTimeImmutable()?->format('Y-m-d\TH:i:s.vP'));
        self::assertSame('2026-11-28 03:26:10.145000', $when->localDateTime()->format('Y-m-d H:i:s.u'));
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function offsets(): iterable
    {
        yield 'colon' => ['2026-01-01T10:00:00+05:30', '+05:30', '2026-01-01T04:30:00+00:00'];
        yield 'no colon' => ['2026-01-01T10:00:00-0800', '-08:00', '2026-01-01T18:00:00+00:00'];
        yield 'lower case z and t' => ['2026-01-01t10:00:00z', 'UTC', '2026-01-01T10:00:00+00:00'];
        yield 'no seconds' => ['2026-01-01T10:00+01:00', '+01:00', '2026-01-01T09:00:00+00:00'];
        yield 'largest offset' => ['2026-01-01T10:00:00-18:00', '-18:00', '2026-01-02T04:00:00+00:00'];
    }

    #[DataProvider('offsets')]
    public function testOffsetForms(string $raw, string $zone, string $inUtc): void
    {
        $when = TransactionDateTime::parse($raw);
        self::assertTrue($when->hasOffset());
        self::assertSame($zone, $when->offset()?->getName());
        self::assertSame($inUtc, $when->toDateTimeImmutable()?->setTimezone(new \DateTimeZone('UTC'))->format(DATE_ATOM));
        self::assertSame($raw, (string) $when);
    }

    public function testFractionDigitsPastTheMicrosecondAreDropped(): void
    {
        $when = TransactionDateTime::parse('2026-01-01T10:00:00.123456789');
        self::assertSame('123456', $when->localDateTime()->format('u'));
        self::assertSame('2026-01-01T10:00:00.123456789', $when->raw);
        self::assertSame('500000', TransactionDateTime::parse('2026-01-01T10:00:00.5Z')->localDateTime()->format('u'));
    }

    /** @return iterable<string, array{string}> */
    public static function unreadable(): iterable
    {
        yield 'not a date' => ['garbage'];
        yield 'date only' => ['2026-01-01'];
        yield 'impossible day' => ['2026-02-30T10:00:00'];
        yield 'impossible hour' => ['2026-01-01T25:00:00'];
        yield 'impossible second' => ['2026-01-01T10:00:60'];
        yield 'offset past 18 hours' => ['2026-01-01T10:00:00+18:30'];
        yield 'offset minutes past 59' => ['2026-01-01T10:00:00+05:60'];
        yield 'fraction without seconds' => ['2026-01-01T10:00.5'];
        yield 'text after the offset' => ['2026-01-01T10:00:00Zjunk'];
        yield 'other separator' => ['2026-01-01X10:00:00'];
    }

    #[DataProvider('unreadable')]
    public function testAFormItCannotReadThrowsFromParseAndIsKeptByFromApi(string $raw): void
    {
        try {
            TransactionDateTime::parse($raw);
            self::fail('expected parse() to throw for ' . $raw);
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString('Not an ISO 8601 date-time', $e->getMessage());
        }
        $kept = TransactionDateTime::fromApi($raw);
        self::assertNotNull($kept);
        self::assertSame($raw, $kept->raw);
        self::assertFalse($kept->isParsed());
        self::assertFalse($kept->hasOffset());
        self::assertNull($kept->toDateTimeImmutable());
        $this->expectException(\LogicException::class);
        $kept->localDateTime();
    }

    public function testNoValueAndJson(): void
    {
        self::assertNull(TransactionDateTime::fromApi(null));
        self::assertNull(TransactionDateTime::fromApi(''));
        self::assertNull(TransactionDateTime::of(null));
        self::assertSame('{"at":"2026-11-28T03:26:08"}', json_encode(['at' => TransactionDateTime::parse('2026-11-28T03:26:08')]));
    }

    public function testOfRefusesADateTimeTheSdkDidNotRead(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TransactionDateTime::of(new \DateTime('2026-11-28T03:26:08Z'));
    }

    public function testOfRefusesAValueChangedAfterItWasRead(): void
    {
        $read = ObjectSerializer::deserialize('2026-11-28T03:26:08', '\\DateTime');
        self::assertInstanceOf(\DateTime::class, $read);
        self::assertFalse(TransactionDateTime::of($read)->hasOffset());
        $copy = clone $read;
        self::assertSame('2026-11-28T03:26:08', TransactionDateTime::of($copy)->raw);
        foreach ([fn (\DateTime $d) => $d->modify('+1 day'),
            fn (\DateTime $d) => $d->setTimezone(new \DateTimeZone('Asia/Tokyo'))] as $change) {
            $changed = clone $read;
            $change($changed);
            try {
                TransactionDateTime::of($changed);
                self::fail('of() took a changed value');
            } catch (\InvalidArgumentException $e) {
                self::assertStringContainsString('changed after it was read', $e->getMessage());
            }
        }
    }

    /**
     * A model kept in a cache (serialize() and unserialize()) still works with of(), keeps its
     * moment and time zone, and a value changed before it was cached is still refused.
     */
    public function testAModelSurvivesSerializeAndUnserialize(): void
    {
        date_default_timezone_set('America/Los_Angeles');
        $api = new MockApi();
        $api->respond('getTransactionMessage', 200, Cookbook::recorded('GET_transaction-messages_id.200.json'));
        $message = $api->client->transactionMessages->get('00000000-0000-4000-8000-000000000144');

        $copy = unserialize(serialize($message));
        self::assertInstanceOf(TransactionMessage::class, $copy);
        $parsed = $copy->getDateTime();
        self::assertInstanceOf(SentDateTime::class, $parsed);
        self::assertSame('2026-11-28T03:26:08-08:00', $parsed->format(DATE_ATOM));
        self::assertSame('America/Los_Angeles', $parsed->getTimezone()->getName());
        $when = TransactionDateTime::of($parsed);
        self::assertFalse($when?->hasOffset());
        self::assertSame('2026-11-28T03:26:08', $when?->raw);
        $recorded = TransactionDateTime::of($copy->getCreatedDateTime());
        self::assertSame('2026-11-28T03:26:10.145Z', $recorded?->raw);
        self::assertSame('145000', $copy->getCreatedDateTime()?->format('u'));

        $changed = clone $message->getDateTime();
        $changed->modify('+1 day');
        $changedCopy = unserialize(serialize($changed));
        self::assertInstanceOf(SentDateTime::class, $changedCopy);
        self::assertSame('2026-11-29T03:26:08-08:00', $changedCopy->format(DATE_ATOM));
        $this->expectException(\InvalidArgumentException::class);
        TransactionDateTime::of($changedCopy);
    }

    /**
     * More fraction digits than PHP keeps: the serializer keeps the text the API sent. (Its
     * sanitizeTimestamp() fallback is for a \DateTime that rejects such text; PHP 8.1 to 8.4 read
     * it directly, so the fallback's constructor form is checked on its own.)
     */
    public function testTheSentTextIsKeptWhenPhpKeepsFewerFractionDigits(): void
    {
        $sent = '2026-01-01T10:00:00.123456789Z';
        $read = ObjectSerializer::deserialize($sent, '\\DateTime');
        self::assertInstanceOf(\DateTime::class, $read);
        self::assertSame('123456', $read->format('u'));
        self::assertSame($sent, TransactionDateTime::of($read)->raw);

        $fallback = new SentDateTime($sent, ObjectSerializer::sanitizeTimestamp($sent));
        self::assertSame($sent, $fallback->sentText());
        self::assertSame('2026-01-01T10:00:00.123456+00:00', $fallback->format('Y-m-d\\TH:i:s.uP'));
        $when = TransactionDateTime::of($fallback);
        self::assertTrue($when->hasOffset());
        self::assertSame($sent, $when->raw);
    }

    /**
     * Through the client, with the recorded answer of GET /transaction-messages/{id} (a Mastercard
     * message, dateTime with no offset). getDateTime() is still the \DateTime it was, in PHP's
     * default time zone; of() says there was no offset, whatever that zone is.
     */
    public function testAMessageReadByTheClientSaysWhetherItsTimeHadAnOffset(): void
    {
        date_default_timezone_set('America/Los_Angeles');
        $api = new MockApi();
        $api->respond('getTransactionMessage', 200, Cookbook::recorded('GET_transaction-messages_id.200.json'));
        $message = $api->client->transactionMessages->get('00000000-0000-4000-8000-000000000144');

        $parsed = $message->getDateTime();
        self::assertInstanceOf(\DateTime::class, $parsed);
        self::assertSame('2026-11-28T03:26:08-08:00', $parsed->format(DATE_ATOM));

        $when = TransactionDateTime::of($parsed);
        self::assertNotNull($when);
        self::assertSame('MASTERCARD', $message->getNetwork());
        self::assertFalse($when->hasOffset());
        self::assertSame('2026-11-28T03:26:08', $when->raw);
        self::assertSame('2026-11-28 03:26:08', $when->localDateTime()->format('Y-m-d H:i:s'));

        $recorded = TransactionDateTime::of($message->getCreatedDateTime());
        self::assertNotNull($recorded);
        self::assertTrue($recorded->hasOffset());
        self::assertSame('2026-11-28T03:26:10.145Z', $recorded->raw);
        self::assertSame(1795836370, $recorded->toDateTimeImmutable()?->getTimestamp());
    }

    public function testAMessageInAWebhookToo(): void
    {
        $body = Cookbook::recorded('GET_transaction-messages_id.200.json');
        [$model, $problem] = Webhooks::readModel(TransactionMessage::class, $body);
        self::assertSame('', $problem);
        self::assertNotNull($model);
        self::assertFalse(TransactionDateTime::of($model->getDateTime())?->hasOffset());

        $mastercard = TransactionWebhookMessage::fromArray(['dateTime' => '2026-11-28T03:26:08', 'network' => 'MASTERCARD']);
        self::assertSame('2026-11-28T03:26:08', $mastercard->dateTimeAsSent?->raw);
        self::assertFalse($mastercard->dateTimeAsSent->hasOffset());
        $visa = TransactionWebhookMessage::fromArray(['dateTime' => '2026-11-28T23:59:59Z', 'network' => 'VISA']);
        self::assertTrue($visa->dateTimeAsSent?->hasOffset());
        self::assertNull(TransactionWebhookMessage::fromArray(['dateTime' => ''])->dateTimeAsSent);
        self::assertNull(TransactionWebhookMessage::fromArray([])->dateTimeAsSent);
    }
}
