# Astrada PHP SDK

The PHP client for the [Astrada API](https://docs.astrada.co): subaccounts, enrollment links,
card subscriptions, transactions, webhooks, the Banking API and the sandbox simulations, from one
client object.

The SDK has no card-enrollment methods. Card enrollment happens in the browser with the Unified
Enrollment SDK v2 or an enrollment link. If you are an approved direct-API partner and send card
data through `$client->request()`, it passes through your server and your PCI scope applies.

PHP 8.1 or later (8.1, 8.2, 8.3 and 8.4 are tested). It works in any framework: the HTTP client is
Guzzle 7, and webhook checks take a raw body and headers or any PSR-7 request (CakePHP, Laravel,
Symfony with the PSR-7 bridge, Slim). API version 2024-02-28.

**Start here:** [sign up for a sandbox](https://astrada.co/sandbox) ·
[Getting Started](https://docs.astrada.co/docs/getting-started-1) ·
[Authentication](https://docs.astrada.co/docs/authentication) ·
[API reference](https://docs.astrada.co/reference)

Questions: support@astrada.co. Bugs and feature requests: [GitHub issues](https://github.com/FidelLimited/astrada-php/issues).
Security problems: report them privately as [SECURITY.md](https://github.com/FidelLimited/astrada-php/blob/main/SECURITY.md) explains.

## Install

```sh
composer require astrada/astrada
```

## First call

With the sandbox credentials from your sign-up in `ASTRADA_ACCOUNT_ID`, `ASTRADA_CLIENT_ID` and
`ASTRADA_CLIENT_SECRET`, list your subaccounts:

```php
$client = new Astrada\Client(environment: 'sandbox'); // reads the three variables
foreach ($client->subaccounts->list(limit: 5) as $subaccount) {
    echo $subaccount->getName(), "\n";
}
```

## Sign in

Sandbox credentials are shown when you sign up at [astrada.co/sandbox](https://astrada.co/sandbox);
Astrada gives you production credentials during onboarding (see
[Authentication](https://docs.astrada.co/docs/authentication)). Sandbox and production are separate
environments with separate credentials, so the client asks which one you mean.

```php
$client = new Astrada\Client(
    environment: 'sandbox', // or 'production'
    accountId: getenv('ASTRADA_ACCOUNT_ID') ?: null,
    clientId: getenv('ASTRADA_CLIENT_ID') ?: null,
    clientSecret: getenv('ASTRADA_CLIENT_SECRET') ?: null,
);
```

The client signs in on its first call, keeps the token and gets a new one 30 seconds before it
expires. The card APIs, the Banking API and `$client->sandbox` share that one sign-in. If you leave
out the three credentials, the client reads the `ASTRADA_ACCOUNT_ID`, `ASTRADA_CLIENT_ID` and
`ASTRADA_CLIENT_SECRET` environment variables.

Make one client and keep it: register it once in your service container (in CakePHP, for example,
in `Application::services()`) and reuse it for every call a worker makes. Under PHP-FPM each request
still starts a new process state, so a new client there would sign in on every request. Pass a
PSR-16 cache as `tokenCache` and the token is shared instead: a new client reuses it until 30
seconds before it expires (half its lifetime for a token shorter than a minute). Under PHP-FPM this
is the recommended setup. The key is made from the base URL, the account, the client id and a hash
of the client secret, so sandbox and production tokens never mix and a rotated or wrong secret has
to sign in. The cache holds a bearer token: use one only your application can read (APCu, or your
own Redis), never a shared one. A cache that fails is ignored and the client signs in as usual.
With a Redis shared by several hosts, keep their clocks in sync (NTP): each entry stores the time it
stops being used, and the 30-second margin covers normal drift, not clocks minutes apart.

<!-- lint-only -->
```php
// Any PSR-16 cache works; this one is symfony/cache over APCu.
public function services(\Cake\Core\ContainerInterface $container): void
{
    $container->addShared(\Astrada\Client::class, fn () => new \Astrada\Client(
        environment: 'production',
        tokenCache: new \Symfony\Component\Cache\Psr16Cache(new \Symfony\Component\Cache\Adapter\ApcuAdapter('astrada')),
    ));
}
```

What a failed sign-in throws:

| Sign-in answer | Throws |
|---|---|
| `400` or `401` (refused) | `Astrada\Exceptions\AuthenticationException`, with the reason the sign-in service gave and a hint; nothing is sent to the API |
| `404` (a wrong `accountId`) | `NotFoundException` |
| `429` (rate limited) | `RateLimitException`, after the sign-in is retried like other calls |
| `5xx` (failed on Astrada's side) | `ServerException`, after the sign-in is retried like other calls |

A refused sign-in's message reads, for example:

```text
(401) Login failed (401): Invalid client credentials. Check clientId and clientSecret, and that they were made in this environment (sandbox and production credentials are separate).: Invalid client credentials [invalid_client]
```

`$e->getDetail()` is the sign-in service's own `error_description`, and `$e->getErrorCode()` its
error code.

If the API answers `401` to a call (the token was revoked or ended early), the client forgets the
token, signs in again and sends that call once more. A second `401` throws `UnauthorizedException`; the
client does not keep trying.

## Mint a token for the browser enrollment SDK

The Unified Enrollment SDK v2 in your page asks your backend for a token (its `getAccessToken`
option). Mint it with your **SDK client**: the separate client id and secret Astrada gives you for
the browser.

Never hand the browser a token of your backend client: it would carry every scope the backend
holds. So `mintSdkAccessToken()` refuses the backend client's own `clientId` unless that client
calls the sandbox API.

The token carries every scope the SDK client holds. List in `$allowedScopes` only the scopes the
browser calls need (see the [SDK credentials table](https://docs.astrada.co/docs/authentication#sdk-credentials));
the call then throws `UnexpectedScopesException` instead of returning a token that carries any other
scope. The token is not tied to one subaccount, so check on your server that the signed-in user may
use the subaccount the page opens. Each call mints a new token (tokens last 5 minutes).

On a sandbox self sign-up account (one client for both uses, never in production), leave
`$allowedScopes` out.

```php
$token = $client->mintSdkAccessToken(
    (string) getenv('ASTRADA_SDK_CLIENT_ID'),
    (string) getenv('ASTRADA_SDK_CLIENT_SECRET'),
    allowedScopes: ['subaccounts:read', 'card-subscriptions:read', 'card-subscriptions:create',
        'card-subscriptions:write', // only until Astrada has switched your SDK client to :create
        'card-verifications:read', 'card-verifications:write', 'enrollment-methods:write',
        'network-bulk-enrollments:write', 'banking:read', 'banking:write'], // Example: replace with the scopes the browser calls need
); // return this from your backend's token route, as plain text
```

## List subaccounts

```php
$page = $client->subaccounts->list(limit: 2);
foreach ($page->items as $subaccount) {
    echo $subaccount->getId(), ' ', $subaccount->getName(), "\n";
}
```

Every API area is a property of the client: `$client->subaccounts`, `$client->enrollmentLinks`,
`$client->cardSubscriptions`, `$client->cardVerifications`, `$client->transactions`,
`$client->transactionMessages`, `$client->webhooks`, `$client->cards`, `$client->binLookup`,
`$client->enrollmentMethods`, `$client->networkBulkEnrollments`, `$client->networkBulkFeeds`,
`$client->bankLinks`, `$client->bankAccounts`, `$client->bankSubscriptions`,
`$client->bankTransactions`, `$client->transactionMatches` and `$client->sandbox`.

Each method returns a model (`Astrada\Model\...` for the card APIs, `Astrada\Banking\Model\...` for
the Banking API) with a getter per field, named after the API's field (`getId()`, `getCreatedAt()`).
Times are `\DateTime` objects. `json_encode($model)` gives the API's JSON. Optional arguments are
named arguments, as above.

To read every page, see [Pagination](#pagination).

## Enroll a card

An enrollment link is a hosted page where a cardholder enrolls their card. Create one for a
subaccount and send its URL to the cardholder. A request body is the model or an array with the
field names of the API reference:

```php
$subaccountId = $page->items[0]->getId();

$link = $client->enrollmentLinks->create([
    'subaccountId' => $subaccountId,
    'kind' => 'cardholder', // a personal link; 'team' makes one link for many people
]);
echo 'Send this link: ', $link->getUrl(), "\n";
```

A body array is checked before anything is sent: a missing required field, or a field the API does
not have, throws `Astrada\Exceptions\ApiValueException` naming it (`params.subaccountId is required`).

When the cardholder finishes, a card subscription exists for their card (and a
`cardsubscription.created` webhook is sent, see [Receive webhooks](#receive-webhooks)):

```php
$subscriptions = $client->cardSubscriptions->list(subaccountId: $subaccountId);
foreach ($subscriptions as $subscription) {
    echo $subscription->getCardId(), ' ', $subscription->getState(), "\n";
}
```

Other ways to enroll (the embedded enrollment SDK, network bulk enrollment and bank linking) are
described in the [enrollment guides](https://docs.astrada.co/docs).

## Find out why a card failed

A failed verification has a `failureReason`: a stable `category` to branch on, a `description` you
can show the cardholder, and whether a retry can work (`retryable`).

```php
use Astrada\Enums\CardVerificationState;

$cardId = $subscriptions->items[0]->getCardId();

foreach ($client->cardVerifications->list($cardId, state: CardVerificationState::FAILED->value) as $verification) {
    $reason = $verification->getFailureReason();
    if ($reason !== null) {
        echo $reason->getCategory(), ' ', $reason->getDescription(), ' retryable: ', var_export($reason->getRetryable(), true), "\n";
    }
}
```

## Expand related resources

`expand:` on a transaction, card subscription or card read (`get`, `list` and `listAll`) adds the
related resources to the same answer, under `_embedded`. `Astrada\Expanded::of()` gives them to you
with a getter each, so there is no `_embedded` to reach into:

| Resource | `expand:` values | Getters on `Expanded::of($resource)` |
|---|---|---|
| `Astrada\Model\Transaction` | `card`, `cardSubscription`, `cardholder` | `getCard()`, `getCardSubscription()`, `getCardholder()` |
| `Astrada\Model\CardSubscription` | `card`, `cardholder` | `getCard()`, `getCardholder()` |
| `Astrada\Model\Card` | `cardholder` | `getCardholder()` |

```php
use Astrada\Expanded;

$transactionId = '9e4c1a52-7d3b-4f8e-a1c6-5b2d8e7f0a13'; // Example: a transaction id from a list or a webhook
$transaction = $client->transactions->get($transactionId, expand: ['card', 'cardholder']);
$card = Expanded::of($transaction)->getCard(); // an Astrada\Model\Card, or null
echo 'card ending ', $card?->getLast4digits() ?? 'unknown', "\n";
```

A getter returns `null` when that resource was not asked for in `expand:`, and when it no longer
exists: a card whose card subscriptions were all deleted is not added, and neither is the
cardholder of a card that has no cardholder data. Each expanded resource needs its own read scope:
`cards:read` for `card`, `cardholder:read` for `cardholder` and `card-subscriptions:read` for
`cardSubscription`. Asking to expand a resource your credentials cannot read is refused with a
`403` (`ForbiddenException`).

## Read a transaction's messages

A transaction lists its messages (the authorization, the clearing, a reversal or a refund, as the
card network sent them) as links in `_links.messages`. `$client->transactions->messages()` reads
each of them with `$client->transactionMessages->get()`, one call at a time, and returns them oldest
first by `createdDateTime` (a message without one goes last). A link with no readable id is skipped
without an error and makes no call, so the result can hold fewer messages than `_links.messages`
has links. `Transactions::messageIds()` gives just the ids, read from the links (a trailing `/` is
ignored and the id is percent-decoded), without a call:

```php
use Astrada\Resources\Transactions;

echo count(Transactions::messageIds($transaction)), " messages\n";
foreach ($client->transactions->messages($transaction) as $message) {
    echo $message->getMessageType(), ' ', $message->getResult(), "\n";
}
```

`messages()` needs the `transaction-messages:read` scope. An error from one of the reads is thrown
as it is (a `NotFoundException`, a `RateLimitException` once the retries are used up).

## Enums

`Astrada\Enums` has one backed enum per set of values the API uses (`CardSubscriptionState`,
`EventType`, `NetworkCode` and the rest). The models hold these values as plain strings, so a value
the API adds later is kept as sent and never breaks a response. Compare with `->value`, or use
`tryFrom()`, which gives `null` for a value newer than this SDK:

```php
use Astrada\Enums\CardSubscriptionState;

$state = CardSubscriptionState::tryFrom($subscriptions->items[0]->getState());
if ($state === CardSubscriptionState::ACTIVE) {
    echo "enrolled\n";
}
```

## Idempotency keys

The creates that support an `Idempotency-Key` (subaccounts, enrollment links and team links,
network bulk enrollments and confirmations, network bulk feeds and webhooks) are always sent with
one: a new random UUID, or the key you pass. If the call times out, loses its connection, or gets
`408`, `429` or `5xx`, the SDK sends it again with **the same key**, so the API runs the create at
most once and answers a repeat with the first result.

Pass your own key when the create belongs to something in your system that can be retried later,
such as a job or an order. Use the same key with the same body for every try of that one create,
and a new key for a new create:

```php
$webhook = $client->webhooks->create([
    'url' => 'https://northwind.example/astrada/webhooks',
    'eventTypes' => ['transaction.created', 'cardsubscription.created'],
    'subaccountId' => $subaccountId,
], idempotencyKey: 'northwind-webhook-setup-1');

if ($client->lastResponse()?->idempotentReplayed()) {
    echo "an earlier call with this key made this webhook\n";
}
```

The answers that are about the key:

| Answer | What it means | What to do |
|---|---|---|
| `409` with code `IDEMPOTENCY_KEY_IN_FLIGHT` | the first request with this key is still running | nothing: the SDK waits and sends it again (twice by default). If that still fails it throws `IdempotencyKeyInFlightException`: send the same request with the same key a few seconds later, and the API answers with the first request's result. After an attempt that got no answer, this can last up to 60 seconds |
| `422` with code `IDEMPOTENCY_KEY_REUSED` | this key was used with a different body | `IdempotencyKeyReusedException`; never retried. Send the new body with a new key |
| `400` with code `IDEMPOTENCY_KEY_INVALID` | the key is not 1 to 255 printable characters without spaces | `BadRequestException`; fix the key |

```php
use Astrada\Exceptions\IdempotencyKeyInFlightException;

$key = 'northwind-subaccount-42';
try {
    $created = $client->subaccounts->create(
        ['name' => 'Northwind Travel', 'configurations' => ['VISA' => ['countries' => '*']]],
        idempotencyKey: $key,
    );
} catch (IdempotencyKeyInFlightException $e) {
    // The first request with this key is still running. Keep $key and send the same create again
    // later (from a queue job, say); the answer is then the first request's result.
}
```

**How many times a create can be sent.** Each send has its own retries, and each 409
`IDEMPOTENCY_KEY_IN_FLIGHT` starts another send, so one create is sent at most `(1 + retries)²`
times, all under one key: 9 times with the default 2 retries. The key makes every repeat safe (the
API runs the create once), but the time adds up. A create that keeps timing out can take about
`(1 + retries)²` times your `timeout`, plus the waits between sends: around 9 minutes with the
defaults. In a web request, give such calls a shorter `timeout`, fewer `retries`, or move the create
to a queue job; keep the key, so a later try under the same key still cannot create a second object.

A create without that header (`$client->bankLinks->create()`, the updates) is never sent twice once
it may have reached the API.

## Simulate activity in the sandbox

The sandbox can make test transactions on enrolled cards and simulate network bulk files (see
[Sandbox API](https://docs.astrada.co/docs/sandbox-api)). Those methods are on `$client->sandbox`.
The simulation's `amount` is in minor units (4500 is 45.00), while every amount the API returns is
in major units (`45.0`). `Astrada\Money` converts between the two with each currency's decimals
(`JPY` has none, `KWD` three): `Money::toMinorUnits(45, 'USD')` is `4500` (rounded half away from
zero) and `Money::fromMinorUnits(4500, 'USD')` is `45.0`. To add amounts up exactly, add their minor
units: whole numbers add exactly, floats do not (`0.1 + 0.2`).

```php
use Astrada\Money;

$accepted = $client->sandbox->simulateTransaction([
    'cardId' => $cardId,
    'type' => 'authorization', // or 'settlement'
    'amount' => Money::toMinorUnits(45, 'USD'), // 4500
]);
```

The simulation runs in the background; the transaction then shows up in
`$client->transactions->list()` and in your webhooks.

`$client->sandbox` only works on a sandbox client: on a client made with `environment: 'production'`
(or with a `baseUrl` that is not the sandbox API), every method throws `SandboxOnlyException` before
sending anything, not even the sign-in. To send sandbox calls through a proxy or a local mock, mark
it: `new Astrada\Client(environment: 'sandbox', baseUrl: 'http://localhost:4010', sandboxBaseUrl: true)`.

`$client->sandbox` also has deletes that clear test data (`deleteSubaccount`,
`deleteCardSubscription`, `deleteNetworkBulkFeed`). They cannot be undone, they wait up to 5
minutes for the answer, and the SDK never retries them, since a second call while the first is
still running is not safe. If one answers `504` (the gateway stops waiting after 29 seconds while
the delete keeps running), read the resource every few seconds until it answers `404`.

To test bulk enrollment, create the feed as in production, then make the network deliver a file
with `simulateBulkFeedFile()`. The simulated cards come from a fixed sandbox pool (see
[Testing Bulk Enrollment](https://docs.astrada.co/docs/sandbox-bulk-enrollment)):

```php
$feed = $client->networkBulkFeeds->create([
    'network' => 'MASTERCARD',
    'networkReference' => 'NW-0001',
    'subaccountId' => $subaccountId,
]);
$client->sandbox->simulateBulkFeedFile('smartdata', 'NW-0001', ['cardCount' => 3]);
```

## Receive webhooks

`Astrada\Webhook\WebhookHandler` checks each delivery's signature with the webhook's `secret`
(returned once when you create the webhook) and calls the handler you registered for its event
type. Every event has a model: `$event->payload()` reads the body as its event type's webhook
payload model. Pass the class you expect, `$event->payload(BankLinkCompletedWebhookPayload::class)`,
to get it typed (`null` for an event of another type). `$event->data` is also typed by the event
type, as it was before `payload()` existed:

| Event type | `$event->payload()` | `$event->data` |
|---|---|---|
| `transaction.created`, `transaction.updated` | `TransactionWebhookPayload` | `Astrada\Model\Transaction` |
| `transactionmessage.created` | `TransactionMessageWebhookPayload` | `Astrada\Model\TransactionMessage` |
| `cardsubscription.created`, `cardsubscription.updated` | `CardSubscriptionWebhookPayload` | `Astrada\Model\CardSubscription` |
| `cardholder.updated` | `CardholderWebhookPayload` | `Astrada\Model\Cardholder` |
| `banklink.completed` | `BankLinkCompletedWebhookPayload` | the parsed JSON (arrays) |
| `bankaccount.state_changed` | `BankAccountStateChangedWebhookPayload` | the parsed JSON (arrays) |
| `banktransaction.created` | `BankTransactionCreatedWebhookPayload` | the parsed JSON (arrays) |
| `banktransaction.deleted` | `BankTransactionDeletedWebhookPayload` | the parsed JSON (arrays) |
| `transaction.match.created` | `TransactionMatchCreatedWebhookPayload` | the parsed JSON (arrays) |
| `transaction.match.deleted` | `TransactionMatchDeletedWebhookPayload` | the parsed JSON (arrays) |
| `networkbulkfeed.statechanged` | `NetworkBulkFeedWebhookPayload` | the parsed JSON (arrays) |
| `enrichment.merchant.created` | `MerchantEnrichmentWebhookPayload` | the parsed JSON (arrays) |

A `transaction.created` or `transaction.updated` delivery also carries the transaction's messages.
`$event->messages` gives them as `Astrada\Webhook\TransactionWebhookMessage` objects (`id`,
`messageType`, `network`, `result`, `dateTime`, `approvalCode`, `transactionReference`): a short
form of each message, so read one with `$client->transactionMessages->get($message->id)` for the
other fields. It is an empty list when the delivery has no messages and for every other event type;
a message this SDK cannot read is left out and kept, as sent, in `$event->unreadableMessages`.

The payload classes are in `Astrada\Model`; `Webhooks::PAYLOAD_MODELS` maps each event type to its
class. `payload()` returns `null` for an event type this SDK does not know or a body that does not
fit the model, and `$event->payloadProblem()` says why. A body that does not fit the payload model
still reaches your handler, with `$event->data` and `$event->raw` as before.

`'*'` registers a handler for every event type. It also gets a delivery this SDK cannot read
(`$event->unreadable` is true and `$event->raw` is the parsed body), so it can store deliveries for
a replay.

The check is the same as in Astrada's other SDKs: the `webhook-id`, `webhook-timestamp` and
`webhook-signature` headers (or their `svix-` names), an HMAC-SHA256 signature over
`{id}.{timestamp}.{body}`, and a timestamp at most five minutes from your server's clock. Pass the
body **exactly as received**: decoding and encoding it again changes the bytes and the signature
no longer matches.

**What to answer:**

| Outcome | What it means | Answer |
|---|---|---|
| `handle()` returns | the body was read and the handlers ran (or none is registered for the type) | `2xx`, as soon as handling returns |
| `WebhookEventTypeMismatchException` | signed, but the body is not the kind its `webhook-event-type` header names; a retry would send the same | keep a copy, then `2xx` |
| `WebhookNotJsonException` | signed, but the body is not JSON | keep a copy, then `2xx` |
| `WebhookVerificationException` (catch the two above first: they are subclasses) | the signature does not match, the timestamp is too old or too new, or a header is missing | `400` |
| `WebhookPayloadException` | signed, but the body does not fit its event type's model (often an SDK older than the event); the `'*'` handlers got it first | store it, answer `500`, read it again with `Webhooks::parseStored()` after updating the SDK |

Keep handlers short (record or queue the event, then return), and answer `2xx` as soon as
`handle()` returns.

```php
use Astrada\Enums\EventType;
use Astrada\Exceptions\WebhookEventTypeMismatchException;
use Astrada\Exceptions\WebhookNotJsonException;
use Astrada\Exceptions\WebhookPayloadException;
use Astrada\Exceptions\WebhookVerificationException;
use Astrada\Model\BankLinkCompletedWebhookPayload;
use Astrada\Webhook\WebhookEvent;
use Astrada\Webhook\WebhookHandler;

$webhooks = new WebhookHandler((string) getenv('ASTRADA_WEBHOOK_SECRET'));
$webhooks->on(EventType::TRANSACTION_CREATED, function (WebhookEvent $event): void {
    $transaction = $event->data; // an Astrada\Model\Transaction
    echo 'transaction ', $transaction->getId(), "\n";
    foreach ($event->messages as $message) { // Astrada\Webhook\TransactionWebhookMessage
        echo '  ', $message->messageType, ' ', $message->result, "\n";
    }
});
$webhooks->on(EventType::CARD_SUBSCRIPTION_CREATED, function (WebhookEvent $event): void {
    echo 'card enrolled: ', $event->data->getCardId(), "\n";
});
$webhooks->on(EventType::BANK_LINK_COMPLETED, function (WebhookEvent $event): void {
    $bankLink = $event->payload(BankLinkCompletedWebhookPayload::class);
    foreach ($bankLink?->getBankAccounts() ?? [] as $bankAccount) {
        echo 'bank account linked: ', $bankAccount->getId(), "\n";
    }
});

function answerDelivery(WebhookHandler $webhooks, string $rawBody, array $headers): int
{
    try {
        $webhooks->handle($rawBody, $headers);
        return 200;
    } catch (WebhookEventTypeMismatchException | WebhookNotJsonException $e) {
        error_log('kept for review: ' . $e->getMessage()); // keep $rawBody and $headers too
        return 200;
    } catch (WebhookVerificationException $e) {
        return 400;
    } catch (WebhookPayloadException $e) {
        error_log('stored for replay: ' . $e->getMessage()); // store $rawBody first
        return 500;
    }
}
```

In a CakePHP controller, hand the handler the request itself (any PSR-7 request works):

<!-- lint-only -->
```php
public function astradaWebhook(): \Cake\Http\Response
{
    $this->request->allowMethod('post');
    try {
        $this->webhooks->handleRequest($this->request);
    } catch (WebhookEventTypeMismatchException | WebhookNotJsonException $e) {
        // keep a copy of (string) $this->request->getBody(), then answer 200
    } catch (WebhookVerificationException $e) {
        return $this->response->withStatus(400);
    } catch (WebhookPayloadException $e) {
        return $this->response->withStatus(500); // after storing the body
    }
    return $this->response->withStatus(200);
}
```

To test your endpoint without a real delivery, sign a body yourself (never for anything that leaves
your tests):

```php
use Astrada\Webhook\Webhooks;

$testSecret = 'whsec_' . base64_encode(random_bytes(32));
$body = json_encode(['_links' => ['self' => ['href' => '/transactions/9e4c1a52-7d3b-4f8e-a1c6-5b2d8e7f0a13']],
    'id' => '9e4c1a52-7d3b-4f8e-a1c6-5b2d8e7f0a13']);
$headers = Webhooks::signTestWebhook($testSecret, $body, eventType: 'transaction.created');
$event = Webhooks::verify($body, $headers, $testSecret);
echo $event->type, "\n";
```

## Reading transaction times

A transaction message's `getDateTime()` is a `\DateTime`, and what it holds depends on the card
network. Visa and Amex send UTC (`...Z`): an exact moment. Mastercard sends the merchant's local date
and time with no offset; Astrada does not receive that merchant's time zone, so it is not an exact
moment, and PHP reads it in your default time zone. `Astrada\TransactionDateTime::of()` gives the
value as the API sent it:

- `hasOffset()`: true when the API sent an offset (Visa, Amex);
- `$raw`: the text the API sent, such as `2026-11-28T03:26:08`;
- `localDateTime()`: the date and time as written, to show as it is;
- `toDateTimeImmutable()`: the exact moment, or null when there is no offset;
- `atOffset(new \DateTimeZone(...))`: the moment, when you know the merchant's zone.

The same goes for `dateTime` in a `transactionmessage.created` webhook. The messages a transaction
webhook carries (`$event->messages`) have `$dateTimeAsSent`, the same kind of value. To order messages
across networks, use `getCreatedDateTime()` (when Astrada recorded the message, in UTC).

<!-- lint-only -->
```php
public function messageTime(\Astrada\Client $client, string $transactionMessageId): string
{
    $message = $client->transactionMessages->get($transactionMessageId);
    $when = \Astrada\TransactionDateTime::of($message->getDateTime());
    return match (true) {
        $when === null => '',
        !$when->isParsed() => $when->raw,
        $when->hasOffset() => $when->toDateTimeImmutable()?->format(DATE_ATOM) ?? $when->raw,
        default => $when->localDateTime()->format('Y-m-d H:i:s') . ' (merchant local time)',
    };
}
```

A link is a `Link` with `getHref()`. `GET /transaction-messages/{id}` has sent `_links.self` as a
bare path rather than `{"href": ...}`; the SDK reads that as the link's href too.

## Pagination

Every list returns one `Astrada\Page`, which you can loop over:

- `$page->items`;
- `$page->hasMore`;
- `$page->nextCursor`, which you pass back as `cursor:` for the next page (for the lists that page
  by offset, such as `$client->cards->list()`, it is that offset, as a string);
- `$page->raw`: the API's own list object (with `getTotalItems()` where the API sends it).

`listAll()` reads every page for you and yields the items, asking for the next page only when the
loop gets there:

```php
$first = $client->subaccounts->list(limit: 100);
if ($first->hasMore) {
    $second = $client->subaccounts->list(limit: 100, cursor: $first->nextCursor);
}

foreach ($client->subaccounts->listAll(limit: 100) as $eachSubaccount) {
    echo $eachSubaccount->getId(), "\n";
}
```

## Exceptions

Every error the SDK throws is an `Astrada\Exceptions\AstradaException` (a `RuntimeException`). An error
answer from the API, or no answer at all, is an `ApiException` with:

- `getStatus()` (0 when no answer arrived; `getCode()` is the same number);
- `getErrorCode()`, the problem's `code` when the API sends one, such as `IDEMPOTENCY_KEY_IN_FLIGHT`;
- `getTitle()` and `getDetail()`;
- `getItems()`: the problems listed in a `400` or `422`;
- `getRaw()`: the error body, parsed, and `getBody()`: the raw text;
- `getRetryAfterSeconds()`, `getRequestId()`, `getCorrelationId()` and `getHeaders()`.

```php
use Astrada\Exceptions\AstradaException;
use Astrada\Exceptions\NotFoundException;

try {
    $client->subaccounts->get('00000000-0000-4000-8000-000000000000');
} catch (NotFoundException $e) {
    echo 'Not found: ', $e->getDetail(), "\n";
} catch (AstradaException $e) {
    echo 'Failed: ', $e->getStatus(), ' ', $e->getTitle(), ' ', $e->getDetail(), "\n";
}
```

| Exception | When |
|---|---|
| `AuthenticationException` | The sign-in was refused with `400` or `401`; its subclass `UnauthorizedException` is a `401` from the API |
| `BadRequestException` | `400`: `getItems()` lists each problem |
| `ForbiddenException` | `403`: often a scope your API client does not have |
| `NotFoundException` | `404` |
| `ConflictException` | `409`; its subclass `IdempotencyKeyInFlightException` (see [Idempotency keys](#idempotency-keys)) |
| `UnprocessableEntityException` | `422`; its subclass `IdempotencyKeyReusedException` |
| `RateLimitException` | `429` after the retries; `getRetryAfterSeconds()` is the wait the API asked for |
| `ServerException` | `5xx` after the retries |
| `AstradaConnectionException` | No answer: the host could not be reached, TLS failed, or the connection broke (status 0) |
| `AstradaTimeoutException` | The subclass of `AstradaConnectionException` for a call or a sign-in that timed out |
| `SandboxOnlyException` | A `$client->sandbox` method, or a sandbox-only path given to `request()`, on a client that is not set up for the sandbox (nothing was sent) |
| `ApiValueException` | A value refused before sending: a missing or empty required argument or body field, a field the API does not have, or an id that is not a UUID (the message names it) |
| `UnexpectedScopesException` | `mintSdkAccessToken()` with `$allowedScopes`: the token carries other scopes, or the sign-in stated none |

A response with a value this SDK does not know yet (a new state or event type) does not fail: the
value is kept as the string the API sent. A field the API definition requires but a response leaves
out is read as `null`.

## Contacting support

When you ask Astrada support about a failed call, quote its request id: `$e->getRequestId()`, which
the error's message also ends with (`Request id: <request id> (correlation id <id>)`). After a call
that worked, `$client->lastResponse()->requestId()` gives it.

Every call sends an `x-correlation-id` header: a new UUID per call that stays the same on its
retries. Pass your own with `correlationId:` on any method (your own request's id, say) to find the
call in Astrada's logs from your side too. `listAll()` sends it on every page.

## Retries and timeouts

Each request waits up to 60 seconds (`timeout:`). The default retry rules:

| Request | Retried? |
|---|---|
| A `GET`, `HEAD`, `PUT`, `DELETE` or `OPTIONS` that gets a `408`, `429`, `500`, `502`, `503` or `504`, or times out waiting for the answer | twice |
| A create that takes an Idempotency-Key, in the same cases, and after `409 IDEMPOTENCY_KEY_IN_FLIGHT` | twice, with the same key |
| Any request that could not connect (so nothing reached the API) | twice, except the sandbox deletes |
| Any request after a `401`, except the sandbox deletes and a client made with your own `accessToken` | once: the client signs in again and sends it again |
| Any other `POST` or `PATCH` that may have reached the API | no: it is never sent again |
| The sandbox deletes | no |
| The sign-in | as a `GET`, after a `429`, a `5xx` or a timeout |

- **Waits:** none before the first retry, then 1 second, 2, 4, at most 8. After
  `IDEMPOTENCY_KEY_IN_FLIGHT` the waits are half a second, then 1, 2, at most 8.
- **`Retry-After`** from the API is waited when it is 60 seconds or less, plus up to 25% more at
  random so a client's parallel calls spread out (`Retry-After: 1` waits 1 to 1.25 seconds); a
  longer one ends the retries and the call throws at once. A malformed `Retry-After` means the usual
  wait. So a `Retry-After: 60` can now wait up to 75 seconds: allow for the extra 25% in any time
  budget you put around a call.
- **Worst case with the default 2 retries:** a call is sent at most 3 times with at most 2 waits,
  so up to 150 seconds of waiting (2 x 75) on top of up to 60 seconds per attempt. A create that
  takes an Idempotency-Key also resends after `IDEMPOTENCY_KEY_IN_FLIGHT` up to 2 times, each send
  with its own retries: at most 9 sends and 8 retry and in-flight waits, so up to 600 seconds of
  waiting (8 x 75) plus up to 60 seconds for each of the 9 sends. A sign-in again after a 401 can
  add sends beyond these.

```php
$patientClient = new Astrada\Client(environment: 'sandbox', timeout: 120, retries: 5);
$quietClient = new Astrada\Client(environment: 'sandbox', retries: 0);
```

## Calling an endpoint the SDK doesn't wrap

If the API has an endpoint this version of the SDK has no method for, call it with
`$client->request()`. It returns the parsed JSON body (as arrays), or `null` for an empty one. It
uses the client's sign-in, retries and exceptions; a `POST` to a create that takes an
Idempotency-Key gets one; and every sandbox-only path gets the same sandbox check as
`$client->sandbox`.

```php
$cardsJson = $client->request('GET', '/cards', query: ['limit' => 5]);
echo count($cardsJson['_embedded']['cards']), "\n";
```

## Testing your code

Pass a Guzzle `MockHandler` as `handler:` and the client sends nothing over the network: it answers
the sign-in and each call from the queue, in order. Two more options make retries exact in tests:
`sleep:` (a callable that gets each wait in seconds, instead of really waiting) and `random:` (a
callable returning a number from 0 up to 1 that sets the random part of a `Retry-After` wait; 0
waits exactly what the API asked).

```php
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;

$mock = new MockHandler([
    new Response(200, [], json_encode(['access_token' => 'test', 'expires_in' => 300])),
    new Response(200, [], json_encode(['_embedded' => ['subaccounts' => []], '_links' => new stdClass()])),
]);
$testClient = new Astrada\Client(environment: 'sandbox', accountId: 'a', clientId: 'b', clientSecret: 'c', handler: $mock);
assert(count($testClient->subaccounts->list()) === 0);
```

## Banking API

The Banking API's areas are on the same client (`$client->bankLinks`, `$client->bankAccounts`,
`$client->bankSubscriptions`, `$client->bankTransactions`, `$client->transactionMatches`) and share
its sign-in. Bank link ids are strings, not UUIDs.

```php
foreach ($client->bankLinks->listAll(subaccountId: $subaccountId) as $bankLink) {
    echo $bankLink->getId(), ' ', $bankLink->getState(), "\n";
}
```

## The generated classes

Under each area is a class generated from the API definition (`$client->subaccounts->api()` is an
`Astrada\Api\SubaccountsApi`), with every operation's `...WithHttpInfo()` variant, which also gives
the status and headers. Its pages are in [docs/](docs). Build one yourself with the client's sign-in,
retries and errors: `new Astrada\Api\CardApi($client->guzzle('main'), $client->configuration)`.

## Versions

The SDK follows semantic versioning; see [CHANGELOG.md](CHANGELOG.md). Before 1.0.0, a minor
version (0.1 to 0.2) can include breaking changes, each listed in the changelog, so require a
minor range such as `^0.1` and read the changelog before moving to the next minor version. The User-Agent header sends
the SDK's version (`astrada-php/<version>`).
