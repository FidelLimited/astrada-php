<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Banking\Api\BankAccountsApi;
use Astrada\Banking\Model;
use Astrada\Internal\Pages;
use Astrada\Internal\Params;
use Astrada\Page;

/**
 * Bank accounts (Banking API): $client->bankAccounts. update() takes BankAccountCardsUpdate or
 * BankAccountDisconnect (or an array of JSON fields).
 *
 * @extends Resource<BankAccountsApi>
 */
final class BankAccounts extends Resource
{
    public function get(string $bankAccountId, ?string $correlationId = null): Model\BankAccount
    {
        $id = Params::id('bankAccountId', $bankAccountId);
        return self::expect(Model\BankAccount::class, $this->run($correlationId, fn () => $this->api->getBankAccount($id)));
    }

    /** @return Page<Model\BankAccount> */
    public function list(?string $subaccountId = null, ?string $state = null, ?string $cardId = null, ?int $limit = null, ?string $cursor = null, ?string $correlationId = null): Page
    {
        $subaccountId = Params::uuid('subaccountId', $subaccountId);
        $cardId = Params::uuid('cardId', $cardId);
        return $this->run($correlationId, fn () => Pages::page($this->api->listBankAccounts($subaccountId, $state, $cardId, $limit, $cursor)));
    }

    /** @return \Generator<int, Model\BankAccount> */
    public function listAll(?string $subaccountId = null, ?string $state = null, ?string $cardId = null, ?int $limit = null, ?string $correlationId = null): \Generator
    {
        return Pages::every(fn (?string $cursor) => $this->list($subaccountId, $state, $cardId, $limit, $cursor, $correlationId));
    }

    /** @param Model\BankAccountCardsUpdate|Model\BankAccountDisconnect|Model\BankAccountUpdateParams|array<string, mixed> $params */
    public function update(
        string $bankAccountId,
        Model\BankAccountCardsUpdate|Model\BankAccountDisconnect|Model\BankAccountUpdateParams|array $params,
        ?string $correlationId = null,
    ): Model\BankAccountUpdateResult {
        $id = Params::id('bankAccountId', $bankAccountId);
        if (is_array($params)) {
            Variants::needsAVariant('UpdateBankAccount', $params, [Model\BankAccountCardsUpdate::class, Model\BankAccountDisconnect::class]);
            // Built as the variant the array is, then wrapped: the generated oneOf class requires every
            // variant's fields at once, so ['cardIds' => [...]] alone was refused for a missing state.
            $hasCards = array_key_exists('cardIds', $params);
            $hasState = array_key_exists('state', $params);
            if ($hasCards && !$hasState) {
                $body = Variants::wrap(Params::body(Model\BankAccountCardsUpdate::class, $params), Model\BankAccountUpdateParams::class);
            } elseif ($hasState && !$hasCards) {
                $body = Variants::wrap(Params::body(Model\BankAccountDisconnect::class, $params), Model\BankAccountUpdateParams::class);
            } else {
                $body = Params::body(Model\BankAccountUpdateParams::class, $params);
            }
        } elseif ($params instanceof Model\BankAccountUpdateParams) {
            $body = $params;
        } else {
            $body = Variants::wrap($params, Model\BankAccountUpdateParams::class);
        }
        return self::expect(Model\BankAccountUpdateResult::class, $this->run($correlationId, fn () => $this->api->updateBankAccount($id, $body)));
    }

    public function delete(string $bankAccountId, ?string $correlationId = null): void
    {
        $id = Params::id('bankAccountId', $bankAccountId);
        $this->run($correlationId, fn () => $this->api->deleteBankAccount($id));
    }

    /** @param Model\BankAccountBackfillParams|array<string, mixed> $params */
    public function backfill(string $bankAccountId, Model\BankAccountBackfillParams|array $params, ?string $correlationId = null): Model\BankAccountBackfillResult
    {
        $id = Params::id('bankAccountId', $bankAccountId);
        $body = Params::body(Model\BankAccountBackfillParams::class, $params);
        return self::expect(Model\BankAccountBackfillResult::class, $this->run($correlationId, fn () => $this->api->backfillBankAccount($id, $body)));
    }

    public function refresh(string $bankAccountId, ?string $correlationId = null): Model\BankAccountRefreshResult
    {
        $id = Params::id('bankAccountId', $bankAccountId);
        return self::expect(Model\BankAccountRefreshResult::class, $this->run($correlationId, fn () => $this->api->refreshBankAccount($id)));
    }

    public function refreshTransactions(string $bankAccountId, ?string $correlationId = null): Model\BankAccountTransactionsRefreshResult
    {
        $id = Params::id('bankAccountId', $bankAccountId);
        return self::expect(Model\BankAccountTransactionsRefreshResult::class, $this->run($correlationId, fn () => $this->api->refreshBankAccountTransactions($id)));
    }

    /** @param Model\BankAccountLinkCardsParams|array<string, mixed> $params */
    public function linkEnrolledCards(Model\BankAccountLinkCardsParams|array $params, ?string $correlationId = null): Model\BankAccountLinkCardsResult
    {
        $body = Params::body(Model\BankAccountLinkCardsParams::class, $params);
        return self::expect(Model\BankAccountLinkCardsResult::class, $this->run($correlationId, fn () => $this->api->linkEnrolledCards($body)));
    }

    /** @param Model\BankAccountMaintenanceParams|array<string, mixed> $params */
    public function runMaintenance(Model\BankAccountMaintenanceParams|array $params, ?string $correlationId = null): Model\BankAccountMaintenanceResult
    {
        $body = Params::body(Model\BankAccountMaintenanceParams::class, $params);
        return self::expect(Model\BankAccountMaintenanceResult::class, $this->run($correlationId, fn () => $this->api->runBankAccountMaintenance($body)));
    }
}
