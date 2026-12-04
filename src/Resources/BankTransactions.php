<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Banking\Api\BankTransactionsApi;
use Astrada\Banking\Model;
use Astrada\Internal\Pages;
use Astrada\Internal\Params;
use Astrada\Page;

/**
 * Bank transactions (Banking API): $client->bankTransactions. Every call is per subaccount.
 *
 * @extends Resource<BankTransactionsApi>
 */
final class BankTransactions extends Resource
{
    public function get(string $subaccountId, string $transactionId, ?string $correlationId = null): Model\BankTransaction
    {
        $subaccount = Params::id('subaccountId', $subaccountId);
        $id = Params::id('transactionId', $transactionId);
        return self::expect(Model\BankTransaction::class, $this->run($correlationId, fn () => $this->api->getBankTransaction($subaccount, $id)));
    }

    /** @return Page<Model\BankTransaction> */
    public function list(
        string $subaccountId,
        ?string $bankAccountId = null,
        ?string $cardId = null,
        ?\DateTime $startDate = null,
        ?\DateTime $endDate = null,
        ?float $minAmount = null,
        ?float $maxAmount = null,
        ?string $transactionType = null,
        ?string $matched = null,
        ?string $source = null,
        ?int $limit = null,
        ?string $cursor = null,
        ?string $correlationId = null,
    ): Page {
        $subaccount = Params::id('subaccountId', $subaccountId);
        $bankAccountId = Params::uuid('bankAccountId', $bankAccountId);
        $cardId = Params::uuid('cardId', $cardId);
        return $this->run($correlationId, fn () => Pages::page($this->api->listBankTransactions(
            $subaccount, $bankAccountId, $cardId, $startDate, $endDate, $minAmount, $maxAmount,
            $transactionType, $matched, $source, $limit, $cursor,
        )));
    }

    /** @return \Generator<int, Model\BankTransaction> */
    public function listAll(
        string $subaccountId,
        ?string $bankAccountId = null,
        ?string $cardId = null,
        ?\DateTime $startDate = null,
        ?\DateTime $endDate = null,
        ?float $minAmount = null,
        ?float $maxAmount = null,
        ?string $transactionType = null,
        ?string $matched = null,
        ?string $source = null,
        ?int $limit = null,
        ?string $correlationId = null,
    ): \Generator {
        return Pages::every(fn (?string $cursor) => $this->list(
            $subaccountId, $bankAccountId, $cardId, $startDate, $endDate, $minAmount, $maxAmount,
            $transactionType, $matched, $source, $limit, $cursor, $correlationId,
        ));
    }

    /** @param Model\BankTransactionWebhooksParams|array<string, mixed> $params */
    public function triggerWebhooks(string $subaccountId, Model\BankTransactionWebhooksParams|array $params, ?string $correlationId = null): Model\BankTransactionWebhooksResult
    {
        $subaccount = Params::id('subaccountId', $subaccountId);
        $body = Params::body(Model\BankTransactionWebhooksParams::class, $params);
        return self::expect(Model\BankTransactionWebhooksResult::class, $this->run($correlationId, fn () => $this->api->triggerBankTransactionWebhooks($subaccount, $body)));
    }
}
