<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Api\TransactionsApi;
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
}
