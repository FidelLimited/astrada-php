<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Banking\Api\TransactionMatchesApi;
use Astrada\Banking\Model;
use Astrada\Internal\Pages;
use Astrada\Internal\Params;
use Astrada\Page;

/**
 * Matches between bank and card transactions (Banking API): $client->transactionMatches.
 *
 * @extends Resource<TransactionMatchesApi>
 */
final class TransactionMatches extends Resource
{
    public function get(string $subaccountId, string $transactionMatchId, ?string $correlationId = null): Model\TransactionMatch
    {
        $subaccount = Params::id('subaccountId', $subaccountId);
        $id = Params::id('transactionMatchId', $transactionMatchId);
        return self::expect(Model\TransactionMatch::class, $this->run($correlationId, fn () => $this->api->getTransactionMatch($subaccount, $id)));
    }

    /** @return Page<Model\TransactionMatch> */
    public function list(
        string $subaccountId,
        ?string $bankAccountId = null,
        ?string $cardId = null,
        ?string $bankTransactionId = null,
        ?string $cardTransactionId = null,
        ?string $minConfidence = null,
        ?\DateTime $startDate = null,
        ?\DateTime $endDate = null,
        ?int $limit = null,
        ?string $cursor = null,
        ?string $correlationId = null,
    ): Page {
        $subaccount = Params::id('subaccountId', $subaccountId);
        $bankAccountId = Params::uuid('bankAccountId', $bankAccountId);
        $cardId = Params::uuid('cardId', $cardId);
        $bankTransactionId = Params::uuid('bankTransactionId', $bankTransactionId);
        $cardTransactionId = Params::uuid('cardTransactionId', $cardTransactionId);
        return $this->run($correlationId, fn () => Pages::page($this->api->listTransactionMatches(
            $subaccount, $bankAccountId, $cardId, $bankTransactionId, $cardTransactionId, $minConfidence,
            $startDate, $endDate, $limit, $cursor,
        )));
    }

    /** @return \Generator<int, Model\TransactionMatch> */
    public function listAll(
        string $subaccountId,
        ?string $bankAccountId = null,
        ?string $cardId = null,
        ?string $bankTransactionId = null,
        ?string $cardTransactionId = null,
        ?string $minConfidence = null,
        ?\DateTime $startDate = null,
        ?\DateTime $endDate = null,
        ?int $limit = null,
        ?string $correlationId = null,
    ): \Generator {
        return Pages::every(fn (?string $cursor) => $this->list(
            $subaccountId, $bankAccountId, $cardId, $bankTransactionId, $cardTransactionId, $minConfidence,
            $startDate, $endDate, $limit, $cursor, $correlationId,
        ));
    }
}
