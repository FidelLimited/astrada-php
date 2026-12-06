<?php

declare(strict_types=1);

namespace Astrada\Tests\Support;

/**
 * Shared pieces of the cookbook tests (tests/Cookbook): made-up ids, the test webhook secret, the
 * recorded API bodies in tests/fixtures/recorded (copies of the TypeScript SDK's test/recorded,
 * lists cut to one item) and a list page in the API's shape.
 */
final class Cookbook
{
    public const EXAMPLES = __DIR__ . '/../../examples';
    public const SUBACCOUNT = '00000000-0000-4000-8000-0000000000a1';
    public const OTHER_SUBACCOUNT = '00000000-0000-4000-8000-0000000000a2';

    /** A made-up test secret, built at run time (the one the other SDKs' cookbook tests use). */
    public static function secret(): string
    {
        return 'whsec_' . base64_encode('standin webhook secret, 32 bytes');
    }

    /** Another made-up secret, for a delivery signed by a webhook you do not hold. */
    public static function otherSecret(): string
    {
        return 'whsec_' . base64_encode('another made-up secret, 32 bytes');
    }

    /** @return array<string, mixed> the body of a recorded response */
    public static function recorded(string $name): array
    {
        $file = json_decode((string) file_get_contents(__DIR__ . '/../fixtures/recorded/' . $name), true, 512, JSON_THROW_ON_ERROR);
        return $file['body'];
    }

    /**
     * A list page as the card APIs send it.
     *
     * @param list<mixed> $items
     * @return array<string, mixed>
     */
    public static function page(string $key, array $items, ?string $nextHref = null): array
    {
        $links = ['self' => ['href' => '/' . $key]];
        if ($nextHref !== null) {
            $links['next'] = ['href' => $nextHref];
        }
        return ['_embedded' => [$key => $items], '_links' => $links];
    }

    /** @return array<string, mixed> the recorded transaction, as a webhook or list sends it (no _embedded) */
    public static function transaction(array $changes = []): array
    {
        $transaction = self::recorded('GET_transactions_id.200.json');
        unset($transaction['_embedded']);
        return array_replace($transaction, $changes);
    }
}
