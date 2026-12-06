<?php

declare(strict_types=1);

namespace Astrada\Tests\Cookbook;

use Astrada\Examples\RegisterWebhookPerSubaccount\DemoRegistrations;
use Astrada\Examples\RegisterWebhookPerSubaccount\EnsureWebhookResult;
use Astrada\Examples\RegisterWebhookPerSubaccount\Registration;
use Astrada\Examples\RegisterWebhookPerSubaccount\WebhookRegistrations;
use Astrada\Exceptions\ApiValueException;
use Astrada\Tests\Support\Cookbook;
use Astrada\Tests\Support\MockApi;
use Astrada\Tests\Support\MockCall;
use PHPUnit\Framework\TestCase;

use function Astrada\Examples\RegisterWebhookPerSubaccount\ensureWebhook;
use function Astrada\Examples\RegisterWebhookPerSubaccount\webhookUrlFor;

use const Astrada\Examples\RegisterWebhookPerSubaccount\DEMO_REGISTRATIONS_FILE;
use const Astrada\Examples\RegisterWebhookPerSubaccount\EVENT_TYPES;

require_once Cookbook::EXAMPLES . '/02-register-webhook-per-subaccount.php';

/** examples/02-register-webhook-per-subaccount.php: the same cases as the other SDKs' recipe tests. */
final class Recipe02RegisterWebhookPerSubaccountTest extends TestCase
{
    private const RECEIVER = 'https://hooks.northwind.example';
    private const WH_STRAY = '00000000-0000-4000-8000-0000000000b1';
    private const WH_OTHER = '00000000-0000-4000-8000-0000000000b2';
    private const WH_NEW = '00000000-0000-4000-8000-0000000000b3';
    private const WH_KEPT = '00000000-0000-4000-8000-0000000000b4';

    public function testFirstRun(): void
    {
        $url = webhookUrlFor(self::RECEIVER . '/', Cookbook::SUBACCOUNT);
        self::assertSame(self::RECEIVER . '/astrada/webhooks/' . Cookbook::SUBACCOUNT, $url);
        $stray = self::webhook(['id' => self::WH_STRAY, 'url' => $url, 'eventTypes' => ['transaction.created']]);
        $elsewhere = self::webhook(['id' => self::WH_OTHER, 'url' => 'https://other.northwind.example/hook']);
        $api = new MockApi();
        $api->respond('listWebhooks', handler: static fn (MockCall $call): array => $call->query('cursor') === 'page2'
            ? [200, Cookbook::page('items', [$stray])]
            : [200, Cookbook::page('items', [$elsewhere], '/webhooks?subaccountId=' . Cookbook::SUBACCOUNT . '&cursor=page2')]);
        $api->respond('createWebhook', handler: static fn (MockCall $call): array => [201, array_replace(
            Cookbook::recorded('POST_webhooks.201.json'), (array) $call->body, ['id' => self::WH_NEW, 'secret' => 'whsec_made-up-for-the-test'])]);
        $api->respond('deleteWebhook', 204);
        $registrations = new TestRegistrations();

        $result = ensureWebhook($api->client, $registrations, Cookbook::SUBACCOUNT, self::RECEIVER);

        self::assertSame(['listWebhooks', 'listWebhooks', 'createWebhook', 'deleteWebhook'], $api->operations());
        self::assertSame(Cookbook::SUBACCOUNT, $api->calls[0]->query('subaccountId'));
        self::assertSame(Cookbook::SUBACCOUNT, $api->calls[1]->query('subaccountId'));
        self::assertEquals(['url' => $url, 'subaccountId' => Cookbook::SUBACCOUNT, 'eventTypes' => EVENT_TYPES,
            'enabled' => true, 'description' => 'Northwind Travel receiver'], $api->calls[2]->body);
        // The SDK sent the create with an Idempotency-Key.
        self::assertNotSame('', $api->calls[2]->headers['idempotency-key'] ?? '');
        self::assertSame('/webhooks/' . self::WH_STRAY, $api->calls[3]->path);
        self::assertEquals(self::ensured(self::WH_NEW, true, false, [self::WH_STRAY]), $result);
        self::assertEquals(new Registration(self::WH_NEW, 'whsec_made-up-for-the-test'), $registrations->saved[Cookbook::SUBACCOUNT]);
    }

    public function testRerunChangesNothingAndDriftedTypesAreUpdated(): void
    {
        $url = webhookUrlFor(self::RECEIVER, Cookbook::SUBACCOUNT);
        $held = new Registration(self::WH_KEPT, 'whsec_made-up-for-the-test');

        $same = new MockApi();
        $same->respond('listWebhooks', 200, Cookbook::page('items', [self::webhook(['id' => self::WH_KEPT, 'url' => $url,
            'eventTypes' => array_reverse(EVENT_TYPES)])]));
        $unchanged = ensureWebhook($same->client, new TestRegistrations([Cookbook::SUBACCOUNT => $held]), Cookbook::SUBACCOUNT, self::RECEIVER);
        self::assertSame(['listWebhooks'], $same->operations());
        self::assertEquals(self::ensured(self::WH_KEPT, false, false, []), $unchanged);

        $drifted = new MockApi();
        $drifted->respond('listWebhooks', 200, Cookbook::page('items', [self::webhook(['id' => self::WH_KEPT, 'url' => $url,
            'eventTypes' => ['transaction.created']])]));
        $drifted->respond('updateWebhook', handler: static fn (MockCall $call): array => [200, array_replace(
            self::webhook(['id' => self::WH_KEPT, 'url' => $url]), (array) $call->body)]);
        $updated = ensureWebhook($drifted->client, new TestRegistrations([Cookbook::SUBACCOUNT => $held]), Cookbook::SUBACCOUNT, self::RECEIVER);
        self::assertSame(['listWebhooks', 'updateWebhook'], $drifted->operations());
        self::assertSame('/webhooks/' . self::WH_KEPT, $drifted->calls[1]->path);
        self::assertSame(['eventTypes' => EVENT_TYPES], $drifted->calls[1]->body);
        self::assertTrue($updated->updated);
    }

    public function testASavedSecretWhoseWebhookIsGone(): void
    {
        $api = new MockApi();
        $api->respond('listWebhooks', 200, Cookbook::page('items', []));
        $api->respond('createWebhook', handler: static fn (MockCall $call): array => [201, array_replace(
            Cookbook::recorded('POST_webhooks.201.json'), (array) $call->body, ['id' => self::WH_NEW, 'secret' => 'whsec_second-made-up'])]);
        $registrations = new TestRegistrations([Cookbook::SUBACCOUNT => new Registration('00000000-0000-4000-8000-0000000000b9', 'whsec_old')]);
        $result = ensureWebhook($api->client, $registrations, Cookbook::SUBACCOUNT, self::RECEIVER);
        self::assertSame(['listWebhooks', 'createWebhook'], $api->operations());
        self::assertTrue($result->created);
        self::assertEquals(new Registration(self::WH_NEW, 'whsec_second-made-up'), $registrations->saved[Cookbook::SUBACCOUNT]);
    }

    public function testExplicitEventTypesAreNotReplacedEvenWhenEmpty(): void
    {
        $api = new MockApi();
        $api->respond('listWebhooks', 200, Cookbook::page('items', []));
        $api->respond('createWebhook', handler: static fn (MockCall $call): array => [201, array_replace(
            Cookbook::recorded('POST_webhooks.201.json'), (array) $call->body, ['id' => self::WH_NEW, 'secret' => 'whsec_made-up-for-the-test'])]);
        ensureWebhook($api->client, new TestRegistrations(), Cookbook::SUBACCOUNT, self::RECEIVER, ['transaction.created']);
        self::assertSame(['transaction.created'], $api->calls[1]->body['eventTypes']);

        // An empty list is passed on as given, not swapped for EVENT_TYPES; the SDK refuses it
        // (a webhook needs at least one event type) before anything is sent.
        $empty = new MockApi();
        $empty->respond('listWebhooks', 200, Cookbook::page('items', []));
        try {
            ensureWebhook($empty->client, new TestRegistrations(), Cookbook::SUBACCOUNT, self::RECEIVER, []);
            self::fail('expected the empty event types to be refused');
        } catch (ApiValueException $e) {
            self::assertStringContainsString('eventTypes', $e->getMessage());
        }
        self::assertSame(['listWebhooks'], $empty->operations());
    }

    public function testDemoSecretsFileIsOwnerOnlyEvenWhenItWasThereBefore(): void
    {
        $work = sys_get_temp_dir() . '/cookbook-r2-' . bin2hex(random_bytes(4));
        mkdir($work);
        $before = (string) getcwd();
        chdir($work);
        try {
            file_put_contents(DEMO_REGISTRATIONS_FILE, '{}');
            chmod(DEMO_REGISTRATIONS_FILE, 0644);
            (new DemoRegistrations())->save(Cookbook::SUBACCOUNT, new Registration(self::WH_STRAY, 'whsec_x'));
            clearstatcache();
            self::assertSame(0600, fileperms(DEMO_REGISTRATIONS_FILE) & 0777);
            self::assertSame('whsec_x', (new DemoRegistrations())->get(Cookbook::SUBACCOUNT)?->secret);
            self::assertFileDoesNotExist(DEMO_REGISTRATIONS_FILE . '.tmp');
        } finally {
            @unlink(DEMO_REGISTRATIONS_FILE);
            chdir($before);
            rmdir($work);
        }
    }

    /**
     * A webhook as GET /webhooks lists it (the recorded one, with these fields).
     *
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    private static function webhook(array $fields): array
    {
        $base = Cookbook::recorded('GET_webhooks.200.json')['_embedded']['items'][0];
        $base = array_replace($base, ['subaccountId' => Cookbook::SUBACCOUNT, '_links' => ['self' => ['href' => '/webhooks/' . $fields['id']]]]);
        return array_replace($base, $fields);
    }

    /** @param list<string> $deleted */
    private static function ensured(string $webhookId, bool $created, bool $updated, array $deleted): EnsureWebhookResult
    {
        $result = new EnsureWebhookResult();
        $result->webhookId = $webhookId;
        $result->created = $created;
        $result->updated = $updated;
        $result->deleted = $deleted;
        return $result;
    }
}

final class TestRegistrations implements WebhookRegistrations
{
    /** @param array<string, Registration> $saved */
    public function __construct(public array $saved = [])
    {
    }

    public function get(string $subaccountId): ?Registration
    {
        return $this->saved[$subaccountId] ?? null;
    }

    public function save(string $subaccountId, Registration $registration): void
    {
        $this->saved[$subaccountId] = $registration;
    }
}
