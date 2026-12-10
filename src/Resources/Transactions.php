<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Api\TransactionsApi;
use Astrada\Http\Transport;
use Astrada\Internal\Pages;
use Astrada\Internal\Params;
use Astrada\Model;
use Astrada\Page;

/**
 * Transactions: $client->transactions. Amounts are in major units (12.34 is 12.34 in the currency).
 *
 * @extends Resource<TransactionsApi>
 */
final class Transactions extends Resource
{
    /**
     * @param TransactionMessages|null $transactionMessages what messages() reads each message with
     *     (the Client passes $client->transactionMessages)
     */
    public function __construct(
        TransactionsApi $api,
        Transport $transport,
        private readonly ?TransactionMessages $transactionMessages = null,
    ) {
        parent::__construct($api, $transport);
    }

    /**
     * The ids of a transaction's messages, read from its `_links.messages`, in link order. No call
     * is made.
     *
     * Each id is the last segment of the link's path: `/transaction-messages/{id}` and a full URL
     * ending in it both work, and a query or fragment after the path is ignored. A link held as a
     * bare string, not a Link, is read as that href. A trailing `/` is ignored and the id is
     * percent-decoded. A link with no readable id (no href, nothing after the host, or a path that
     * ends at `/transaction-messages/`) is skipped without an error, so the result can hold fewer
     * ids than `_links.messages` has links.
     *
     * @return list<string>
     */
    public static function messageIds(Model\Transaction $transaction): array
    {
        // The serializer reads a bare-path link as a Link with that href; a model built by hand
        // may still hold the string, so both are read.
        /** @var array<mixed> $links */
        $links = $transaction->getLinks()?->getMessages() ?? [];
        $ids = [];
        foreach ($links as $link) {
            $id = self::lastPathSegment(is_string($link) ? $link : ($link instanceof Model\Link ? $link->getHref() : null));
            if ($id !== null) {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    /**
     * A transaction's messages: each id from messageIds() read with
     * $client->transactionMessages->get(), one call at a time (which stays clear of rate limits),
     * sorted by `createdDateTime`, oldest first. A message without a createdDateTime goes last;
     * messages with the same time keep their link order. An error from a read is thrown as it is,
     * and the messages read before it are not returned. A link with no readable id is skipped and
     * makes no call, so the result can hold fewer messages than `_links.messages` has links.
     *
     * Scope: transaction-messages:read.
     *
     * @return list<Model\TransactionMessage>
     */
    public function messages(Model\Transaction $transaction, ?string $correlationId = null): array
    {
        $reader = $this->transactionMessages
            ?? throw new \LogicException('This Transactions was made without a TransactionMessages; use $client->transactions');
        $messages = [];
        foreach (self::messageIds($transaction) as $id) {
            $messages[] = $reader->get($id, $correlationId);
        }
        // usort keeps equal elements in their order (PHP 8.0 and later).
        usort($messages, static function (Model\TransactionMessage $a, Model\TransactionMessage $b): int {
            $at = $a->getCreatedDateTime();
            $bt = $b->getCreatedDateTime();
            if ($at === null || $bt === null) {
                return ($at === null) <=> ($bt === null);
            }
            return $at <=> $bt;
        });
        return $messages;
    }

    /** @param list<string>|null $expand */
    public function get(string $transactionId, ?array $expand = null, ?string $correlationId = null): Model\Transaction
    {
        $id = Params::id('transactionId', $transactionId);
        return self::expect(Model\Transaction::class, $this->run($correlationId, fn () => $this->api->getTransaction($id, $expand)));
    }

    /**
     * @param list<string>|null $expand
     * @return Page<Model\Transaction>
     */
    public function list(
        ?string $transactionMessageId = null,
        ?string $subaccountId = null,
        ?string $cardId = null,
        ?string $networkBulkFeedId = null,
        ?string $companyId = null,
        ?string $legalEntityId = null,
        ?string $legalEntityName = null,
        ?string $order = null,
        ?array $expand = null,
        ?int $limit = null,
        ?string $cursor = null,
        ?string $correlationId = null,
    ): Page {
        $transactionMessageId = Params::uuid('transactionMessageId', $transactionMessageId);
        $subaccountId = Params::uuid('subaccountId', $subaccountId);
        $cardId = Params::uuid('cardId', $cardId);
        $networkBulkFeedId = Params::uuid('networkBulkFeedId', $networkBulkFeedId);
        return $this->run($correlationId, fn () => Pages::page($this->api->listTransactions(
            transactionMessageId: $transactionMessageId, subaccountId: $subaccountId, cursor: $cursor,
            cardId: $cardId, networkBulkFeedId: $networkBulkFeedId, companyId: $companyId,
            legalEntityId: $legalEntityId, legalEntityName: $legalEntityName, limit: $limit, order: $order,
            expand: $expand,
        )));
    }

    /**
     * @param list<string>|null $expand
     * @return \Generator<int, Model\Transaction>
     */
    public function listAll(
        ?string $transactionMessageId = null,
        ?string $subaccountId = null,
        ?string $cardId = null,
        ?string $networkBulkFeedId = null,
        ?string $companyId = null,
        ?string $legalEntityId = null,
        ?string $legalEntityName = null,
        ?string $order = null,
        ?array $expand = null,
        ?int $limit = null,
        ?string $correlationId = null,
    ): \Generator {
        return Pages::every(fn (?string $cursor) => $this->list(
            transactionMessageId: $transactionMessageId, subaccountId: $subaccountId, cardId: $cardId,
            networkBulkFeedId: $networkBulkFeedId, companyId: $companyId, legalEntityId: $legalEntityId,
            legalEntityName: $legalEntityName, order: $order, expand: $expand, limit: $limit, cursor: $cursor,
            correlationId: $correlationId,
        ));
    }

    /** The collection a message link points into; a path that ends there carries no id. */
    private const MESSAGE_COLLECTION = 'transaction-messages';

    /**
     * The last non-empty segment of a URL's or path's path part, percent-decoded; null when there
     * is none or when the path ends at the collection itself.
     */
    private static function lastPathSegment(?string $href): ?string
    {
        if ($href === null || $href === '') {
            return null;
        }
        $path = explode('#', explode('?', $href, 2)[0], 2)[0];
        // A protocol-relative link (//host/path) has a host as well. Its -1 stands where "://"
        // would start, so $scheme + 3 below lands just past the "//", as it does after "https://".
        $scheme = str_starts_with($path, '//') ? -1 : strpos($path, '://');
        if ($scheme !== false) {
            // Drop the scheme and host: a URL with nothing after its host has no id.
            $slash = strpos($path, '/', $scheme + 3);
            $path = $slash === false ? '' : substr($path, $slash);
        }
        $segments = array_values(array_filter(explode('/', $path), static fn (string $segment): bool => $segment !== ''));
        if ($segments === []) {
            return null;
        }
        $last = $segments[count($segments) - 1];
        return $last === self::MESSAGE_COLLECTION ? null : rawurldecode($last);
    }
}
