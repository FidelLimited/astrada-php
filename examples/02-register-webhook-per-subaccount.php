<?php

/*
 * Recipe 2: register one webhook per subaccount, before anything happens on it.
 *
 * Each subaccount gets its own webhook, at a URL with the subaccount id in its path, so your
 * receiver (recipe 1) knows which secret to check a delivery with. Astrada returns a webhook's
 * secret only once, when the webhook is created, so this saves it at once. Run it right after you
 * create a subaccount (recipe 3), before any card is enrolled on it: an event that happens while
 * a subaccount has no webhook is not delivered later.
 *
 * Running it again is safe. It keeps the webhook whose secret you hold, updates its event types
 * if they changed, makes a new one if you hold no secret (say a crash came between the create
 * and the save), and deletes any other webhook at the same URL, since your receiver would refuse
 * that webhook's deliveries. Webhooks of the subaccount at other URLs are left alone.
 *
 * Scopes: webhooks:read, webhooks:write.
 * Environment: sandbox or production.
 *
 * Run it:  php examples/02-register-webhook-per-subaccount.php
 * Needs:   ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID, ASTRADA_CLIENT_SECRET, ASTRADA_ENVIRONMENT
 *          (sandbox or production, default sandbox), ASTRADA_SUBACCOUNT_ID, and
 *          WEBHOOK_BASE_URL (your receiver's public https address, such as
 *          https://hooks.northwind.example).
 */

declare(strict_types=1);

namespace Astrada\Examples\RegisterWebhookPerSubaccount;

use Astrada\Client;

// cookbook:start registrations
/** The events this app wants. Add the ones you handle; the worker in recipe 1 logs the rest. */
const EVENT_TYPES = [
    'cardsubscription.created',
    'cardsubscription.updated',
    'transaction.created',
    'transaction.updated',
];

final class Registration
{
    public function __construct(
        public readonly string $webhookId,
        #[\SensitiveParameter] public readonly string $secret,
    ) {
    }
}

/** Where you keep each subaccount's webhook id and secret (a table in your database). */
interface WebhookRegistrations
{
    public function get(string $subaccountId): ?Registration;

    public function save(string $subaccountId, Registration $registration): void;
}

/** The URL of a subaccount's webhook: recipe 1 reads the subaccount id back from the path. */
function webhookUrlFor(string $receiverBaseUrl, string $subaccountId): string
{
    return rtrim($receiverBaseUrl, '/') . '/astrada/webhooks/' . rawurlencode($subaccountId);
}

/** What ensureWebhook did. */
final class EnsureWebhookResult
{
    public string $webhookId = '';
    public bool $created = false;
    public bool $updated = false;
    /** @var list<string> */
    public array $deleted = [];
}

// cookbook:end registrations
// cookbook:start ensure-webhook
/**
 * Makes sure the subaccount has exactly one webhook at your URL, and that you hold its secret.
 *
 * @param list<string>|null $eventTypes
 */
function ensureWebhook(
    Client $client,
    WebhookRegistrations $registrations,
    string $subaccountId,
    string $receiverBaseUrl,
    ?array $eventTypes = null,
): EnsureWebhookResult {
    $wanted = $eventTypes ?? EVENT_TYPES;
    $url = webhookUrlFor($receiverBaseUrl, $subaccountId);
    $saved = $registrations->get($subaccountId);

    // Every webhook of this subaccount at your URL, across all pages.
    $atOurUrl = [];
    foreach ($client->webhooks->listAll(subaccountId: $subaccountId) as $webhook) {
        if ($webhook->getUrl() === $url) {
            $atOurUrl[] = $webhook;
        }
    }

    $result = new EnsureWebhookResult();
    $kept = null;
    foreach ($atOurUrl as $webhook) {
        if ($saved !== null && $webhook->getId() === $saved->webhookId) {
            $kept = $webhook;
            break;
        }
    }
    if ($kept === null) {
        // No webhook whose secret you hold: make one, and save its secret before anything else.
        // The SDK retries this create under one Idempotency-Key, so a lost answer does not make two.
        $created = $client->webhooks->create([
            'url' => $url,
            'subaccountId' => $subaccountId,
            'eventTypes' => $wanted,
            'enabled' => true,
            'description' => 'Northwind Travel receiver',
        ]);
        $registrations->save($subaccountId, new Registration((string) $created->getId(), (string) $created->getSecret()));
        $result->webhookId = (string) $created->getId();
        $result->created = true;
    } else {
        $result->webhookId = (string) $kept->getId();
        $current = $kept->getEventTypes() ?? [];
        sort($current);
        $sortedWanted = $wanted;
        sort($sortedWanted);
        if ($current !== $sortedWanted) {
            $client->webhooks->update($result->webhookId, ['eventTypes' => $wanted]);
            $result->updated = true;
        }
    }

    // Any other webhook at your URL signs with a secret you do not hold, so recipe 1 would answer
    // its deliveries with 400. Delete it, after the one you keep exists.
    foreach ($atOurUrl as $webhook) {
        if ($webhook->getId() !== $result->webhookId) {
            $client->webhooks->delete((string) $webhook->getId());
            $result->deleted[] = (string) $webhook->getId();
        }
    }
    return $result;
}
// cookbook:end ensure-webhook

/** The demo's store: a local file that only you can read (recipe 1's demo reads it too). */
const DEMO_REGISTRATIONS_FILE = '.astrada-webhooks.json';

/**
 * A file for the demo, so a second run finds the webhook it made. It holds secrets: keep it out
 * of git. Your app keeps these in its database, next to the subaccount.
 */
final class DemoRegistrations implements WebhookRegistrations
{
    public function get(string $subaccountId): ?Registration
    {
        $entry = $this->read()[$subaccountId] ?? null;
        return $entry === null ? null : new Registration($entry['webhookId'], $entry['secret']);
    }

    public function save(string $subaccountId, Registration $registration): void
    {
        $everything = $this->read();
        $everything[$subaccountId] = ['webhookId' => $registration->webhookId, 'secret' => $registration->secret];
        // Write a new file readable by you only (0600), then rename it over the old one, so the
        // mode holds even when the file was there before with wider access.
        $temporary = DEMO_REGISTRATIONS_FILE . '.tmp';
        $mask = umask(0077);
        try {
            if (file_put_contents($temporary, json_encode($everything, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)) === false) {
                throw new \RuntimeException('cannot write ' . $temporary);
            }
        } finally {
            umask($mask);
        }
        chmod($temporary, 0600); // in case an earlier .tmp was left with another mode
        rename($temporary, DEMO_REGISTRATIONS_FILE);
    }

    /** @return array<string, array{webhookId: string, secret: string}> */
    private function read(): array
    {
        $text = @file_get_contents(DEMO_REGISTRATIONS_FILE);
        if ($text === false) {
            return [];
        }
        /** @var array<string, array{webhookId: string, secret: string}> $data */
        $data = json_decode($text, true, 512, JSON_THROW_ON_ERROR);
        return $data;
    }
}

function stop(string $message): never
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function clientFromEnv(): Client
{
    $environment = getenv('ASTRADA_ENVIRONMENT') ?: 'sandbox';
    if (!in_array($environment, ['sandbox', 'production'], true)) {
        stop('ASTRADA_ENVIRONMENT must be sandbox or production');
    }
    // Reads ASTRADA_ACCOUNT_ID, ASTRADA_CLIENT_ID and ASTRADA_CLIENT_SECRET.
    return new Client(environment: $environment);
}

function requireEnv(string $name): string
{
    $value = getenv($name);
    if ($value === false || $value === '') {
        stop('Set ' . $name);
    }
    return $value;
}

function main(): void
{
    $result = ensureWebhook(clientFromEnv(), new DemoRegistrations(), requireEnv('ASTRADA_SUBACCOUNT_ID'),
        requireEnv('WEBHOOK_BASE_URL'));
    echo json_encode($result), "\n"; // never the secret: it is a credential
}

// Run directly (php examples/02-register-webhook-per-subaccount.php), not when another file includes this one.
if (get_included_files()[0] === __FILE__) {
    require_once __DIR__ . '/../vendor/autoload.php';
    main();
}
