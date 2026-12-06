<?php

declare(strict_types=1);

namespace Astrada\Tests;

use Astrada\Exceptions\ApiValueException;
use Astrada\Webhook\Base64;
use Astrada\Webhook\TransactionWebhookMessage;
use Astrada\Webhook\Webhooks;
use PHPUnit\Framework\TestCase;

/** Webhook values read without regular expressions: the edge cases each old pattern handled. */
final class WebhookReadingTest extends TestCase
{
    private const BODY = '{"_links":{"self":{"href":"/card-subscriptions/1"}},"id":"0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10"}';
    private const TS = 1733300000; // 2024-12-04T08:13:20Z

    public function testStoredTimestampsWithZOrAnOffset(): void
    {
        $accepted = [
            '2024-12-04T08:13:20Z' => self::TS,
            '2024-12-04T08:13:20z' => self::TS,
            '2024-12-04T08:13:20.999999Z' => self::TS,
            '2024-12-04T08:13:20.1234567890Z' => self::TS, // any number of fraction digits
            '2024-12-04T08:13Z' => self::TS - 20, // seconds are optional
            '2024-12-04T08:13.5Z' => self::TS - 20, // a fraction may follow the minutes
            '2024-12-04T13:43:20+05:30' => self::TS,
            '2024-12-04T13:43:20+0530' => self::TS,
            '2024-12-04T06:43:20-01:30' => self::TS,
            '2024-12-04T06:43:20-0130' => self::TS,
            '2024-12-04T08:13:20+00:00' => self::TS,
        ];
        foreach ($accepted as $timestamp => $expected) {
            self::assertSame($expected, Webhooks::parseStored(self::BODY, null, 'msg_1', $timestamp)->timestamp, $timestamp);
        }
        $refused = [
            '2024-12-04T08:13:20', // no offset
            '2024-12-04 08:13:20Z', // a space, not T
            '2024-12-04t08:13:20Z', // a lower-case t
            '2024-12-04T08:13:20.Z', // a dot without digits
            '2024-12-04T08:13:20+05', '2024-12-04T08:13:20+5:30', '2024-12-04T08:13:20+05:3', '2024-12-04T08:13:20+053:0',
            '2024-12-04T08:13:2Z', '2024-12-04T8:13:20Z', '24-12-04T08:13:20Z', '2024/12/04T08:13:20Z',
            '2024-12-04T08:13:20Z ', ' 2024-12-04T08:13:20Z', "2024-12-04T08:13:20Z\n", '2024-12-04T08:13:20ZZ',
            '2024-02-30T08:13:20Z', '2024-12-04T24:00:00Z', '2024-12-04T08:60:00Z', // not a real date or time
            '٢٠٢٤-12-04T08:13:20Z', '2024-12-04', '',
        ];
        foreach ($refused as $timestamp) {
            try {
                Webhooks::parseStored(self::BODY, null, 'msg_1', $timestamp);
                self::fail('expected ApiValueException for ' . json_encode($timestamp));
            } catch (ApiValueException $e) {
                self::assertStringContainsString('valid timestamp', $e->getMessage());
            }
        }
    }

    public function testMessageDateTimes(): void
    {
        $read = static fn (string $dateTime): ?string => TransactionWebhookMessage::fromArray(['dateTime' => $dateTime])
            ->dateTime?->format('Y-m-d\TH:i:s.uP');
        self::assertSame('2026-12-01T10:00:00.000000+00:00', $read('2026-12-01T10:00:00')); // no offset: read in UTC
        self::assertSame('2026-12-01T10:00:00.000000+00:00', $read('2026-12-01T10:00:00Z'));
        self::assertSame('2026-12-01T10:00:00.000000+00:00', $read('2026-12-01t10:00z'));
        self::assertSame('2026-12-01T10:00:00.000000+00:00', $read('2026-12-01 10:00'));
        self::assertSame('2026-12-01T10:00:00.123456+00:00', $read('2026-12-01T10:00:00.123456789'));
        self::assertSame('2026-12-01T10:00:00.000000+05:30', $read('2026-12-01T10:00:00+0530'));
        self::assertSame('2026-12-01T10:00:00.000000-01:30', $read('2026-12-01T10:00:00-01:30'));
        self::assertNull(TransactionWebhookMessage::fromArray(['dateTime' => ''])->dateTime);
        $refused = ['2026-12-01', '2026-12-01T10', '2026-12-01T10:00.5', '2026-12-01X10:00', '2026-12-01T10:00:00.',
            '2026-12-01T10:00:00+05', '2026-12-01T10:00:00 Z', "2026-12-01T10:00:00Z\n", 'yesterday', '1733300000'];
        foreach ($refused as $dateTime) {
            try {
                TransactionWebhookMessage::fromArray(['dateTime' => $dateTime]);
                self::fail('expected a refusal for ' . json_encode($dateTime));
            } catch (\InvalidArgumentException $e) {
                self::assertSame('dateTime is not a date and time', $e->getMessage());
            }
        }
    }

    public function testMessageIdsInTheFormsPythonsUuidReads(): void
    {
        $accepted = [
            '0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10', '0B9C7E0E-6C1B-4C35-9A52-6A0F4E1F2A10', '0b9c7e0e6c1b4c359a526a0f4e1f2a10',
            '0b9c7e0e-6c1b4c35-9a526a0f4e1f2a10', '{0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10}', '{{0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10',
            '0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10}}}', 'urn:uuid:0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10', 'uuid:0b9c7e0e6c1b4c359a526a0f4e1f2a10',
            'urn:{0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10}',
        ];
        foreach ($accepted as $id) {
            self::assertSame($id, TransactionWebhookMessage::fromArray(['id' => $id])->id);
        }
        $refused = [
            '', 'not-a-uuid', '0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a1', '0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a100',
            '0b9c7e0e--6c1b-4c35-9a52-6a0f4e1f2a10', '-0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10', '0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10-',
            '0b9c7e0-e6c1b-4c35-9a52-6a0f4e1f2a10', 'g b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10', '0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a1g',
            'URN:UUID:0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10', 'uuid:urn:0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10',
            '{uuid:0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10}', '}0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10{', "0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10\n",
            ' 0b9c7e0e-6c1b-4c35-9a52-6a0f4e1f2a10',
        ];
        foreach ($refused as $id) {
            try {
                TransactionWebhookMessage::fromArray(['id' => $id]);
                self::fail('expected a refusal for ' . json_encode($id));
            } catch (\InvalidArgumentException $e) {
                self::assertSame('id is not a UUID', $e->getMessage());
            }
        }
    }

    public function testStrictBase64NeedsWholeGroupsAndOnlyTheNeededPadding(): void
    {
        foreach (['' => '', 'QQ==' => 'A', 'QUI=' => 'AB', 'QUJD' => 'ABC', 'QUJDRA==' => 'ABCD', '+/+/' => "\xfb\xff\xbf"] as $value => $expected) {
            self::assertSame($expected, Base64::strict((string) $value), var_export($value, true));
        }
        foreach (['Q', 'QQ', 'QQ=', 'QUJ', 'Q===', '====', 'QQ=A', '=QQ=', 'QQ==QQ==', 'QU I=', "QUJD\n", '-_-_', 'QUJD====', 'QQ==='] as $value) {
            self::assertNull(Base64::strict($value), var_export($value, true));
        }
    }

    public function testTheCardholderSelfLinkIsComparedBySegment(): void
    {
        $fits = static fn (string $href): bool => Webhooks::eventTypeFits('cardholder.updated', ['_links' => ['self' => ['href' => $href]]]);
        self::assertTrue($fits('/cards/abc/cardholder'));
        self::assertTrue($fits('https://api.astrada.co/cards/abc/cardholder'));
        self::assertTrue($fits('/cards/abc/cardholder?expand=1'));
        self::assertFalse($fits('/cards//cardholder'));
        self::assertFalse($fits('/cards/abc/cardholder/'));
        self::assertFalse($fits('/cards/abc/def/cardholder'));
        self::assertFalse($fits('/cards/abc/Cardholder'));
        self::assertFalse($fits('/cards/abc/cardholders'));
        self::assertFalse($fits('cards/abc/cardholder'));
    }
}
