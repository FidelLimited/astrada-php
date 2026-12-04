<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Exceptions\ApiValueException;
use Astrada\Http\Transport;
use Astrada\Internal\Params;
use Astrada\Sandbox\Api;
use Astrada\Sandbox\Model;

/**
 * The sandbox-only methods: $client->sandbox. Simulations (test transactions and network bulk-feed
 * files) and the deletes that clear test data (deleteSubaccount, deleteCardSubscription,
 * deleteNetworkBulkFeed).
 *
 * The deletes cannot be undone and are never retried by the SDK (a second call while the first runs
 * is not safe). A delete that finishes within the sandbox gateway's 29 seconds answers when done; a
 * longer one gets a 504 while it keeps running. Then read the resource every few seconds: 404 means
 * it finished. A delete runs for at most about 5 minutes, so if the resource still answers after 6
 * minutes, the first delete stopped part-way and calling it again is safe (finished steps are
 * skipped).
 *
 * Every method throws SandboxOnlyException before sending anything (not even the sign-in) unless the
 * client was made with environment 'sandbox' and calls the sandbox API, or a custom baseUrl marked
 * with sandboxBaseUrl: true.
 */
final class Sandbox
{
    /** The bulk-feed file kinds: American Express GL, Mastercard SmartData, and Visa's two kinds. */
    public const BULK_FEED_FILE_TYPES = ['gl', 'smartdata', 'vbds', 'vcf'];

    public function __construct(
        private readonly Api\SubaccountsApi $subaccounts,
        private readonly Api\CardSubscriptionApi $cardSubscriptions,
        private readonly Api\NetworkBulkFeedsApi $networkBulkFeeds,
        private readonly Api\SandboxSimulationApi $simulation,
        private readonly Transport $transport,
    ) {
    }

    /** The generated simulation API class (for its *WithHttpInfo methods). */
    public function api(): Api\SandboxSimulationApi
    {
        return $this->simulation;
    }

    public function deleteSubaccount(string $subaccountId, ?string $correlationId = null): void
    {
        $id = Params::id('subaccountId', $subaccountId);
        $this->run($correlationId, fn () => $this->subaccounts->deleteSubaccount($id));
    }

    public function deleteCardSubscription(string $subscriptionId, ?string $correlationId = null): void
    {
        $id = Params::id('subscriptionId', $subscriptionId);
        $this->run($correlationId, fn () => $this->cardSubscriptions->deleteCardSubscription($id));
    }

    public function deleteNetworkBulkFeed(string $networkBulkFeedId, ?string $correlationId = null): void
    {
        $id = Params::id('networkBulkFeedId', $networkBulkFeedId);
        $this->run($correlationId, fn () => $this->networkBulkFeeds->deleteNetworkBulkFeed($id));
    }

    /** @param Model\SimulateTransactionRequest|array<string, mixed> $params */
    public function simulateTransaction(Model\SimulateTransactionRequest|array $params, ?string $correlationId = null): Model\SimulateTransactionAccepted
    {
        $body = Params::body(Model\SimulateTransactionRequest::class, $params);
        return self::expect(Model\SimulateTransactionAccepted::class, $this->run($correlationId, fn () => $this->simulation->simulateTransaction($body)));
    }

    /** @param Model\SimulateTransactionMessageRequest|array<string, mixed> $params */
    public function simulateTransactionMessage(string $transactionId, Model\SimulateTransactionMessageRequest|array $params, ?string $correlationId = null): Model\SimulateTransactionAccepted
    {
        $id = Params::id('transactionId', $transactionId);
        $body = Params::body(Model\SimulateTransactionMessageRequest::class, $params);
        return self::expect(Model\SimulateTransactionAccepted::class, $this->run($correlationId, fn () => $this->simulation->simulateTransactionMessage($id, $body)));
    }

    /** @param Model\SimulateTransactionScenarioRequest|array<string, mixed> $params */
    public function simulateTransactionScenario(Model\SimulateTransactionScenarioRequest|array $params, ?string $correlationId = null): Model\SimulateTransactionScenarioAccepted
    {
        $body = Params::body(Model\SimulateTransactionScenarioRequest::class, $params);
        return self::expect(Model\SimulateTransactionScenarioAccepted::class, $this->run($correlationId, fn () => $this->simulation->simulateTransactionScenario($body)));
    }

    /** @param Model\SimulateBulkFeedFileGlRequest|array<string, mixed> $params */
    public function simulateBulkFeedFileGl(Model\SimulateBulkFeedFileGlRequest|array $params, ?string $correlationId = null): void
    {
        $body = Params::body(Model\SimulateBulkFeedFileGlRequest::class, $params);
        $this->run($correlationId, fn () => $this->simulation->simulateBulkFeedFileGl($body));
    }

    /** @param Model\SimulateBulkFeedFileSmartdataRequest|array<string, mixed> $params */
    public function simulateBulkFeedFileSmartdata(Model\SimulateBulkFeedFileSmartdataRequest|array $params, ?string $correlationId = null): void
    {
        $body = Params::body(Model\SimulateBulkFeedFileSmartdataRequest::class, $params);
        $this->run($correlationId, fn () => $this->simulation->simulateBulkFeedFileSmartdata($body));
    }

    /** @param Model\SimulateBulkFeedFileVbdsRequest|array<string, mixed> $params */
    public function simulateBulkFeedFileVbds(Model\SimulateBulkFeedFileVbdsRequest|array $params, ?string $correlationId = null): void
    {
        $body = Params::body(Model\SimulateBulkFeedFileVbdsRequest::class, $params);
        $this->run($correlationId, fn () => $this->simulation->simulateBulkFeedFileVbds($body));
    }

    /** @param Model\SimulateBulkFeedFileVcfRequest|array<string, mixed> $params */
    public function simulateBulkFeedFileVcf(Model\SimulateBulkFeedFileVcfRequest|array $params, ?string $correlationId = null): void
    {
        $body = Params::body(Model\SimulateBulkFeedFileVcfRequest::class, $params);
        $this->run($correlationId, fn () => $this->simulation->simulateBulkFeedFileVcf($body));
    }

    /**
     * Simulate the network delivering a bulk-feed file for a feed you created. Picks
     * simulateBulkFeedFileGl, ...Smartdata, ...Vbds or ...Vcf by $type.
     *
     * @param string $type 'gl' (American Express), 'smartdata' (Mastercard), 'vbds' or 'vcf' (Visa)
     * @param string $networkReference the feed's network reference, as given when it was created
     * @param array<string, mixed> $fields the other request fields, by their JSON names (cardCount,
     *     newCardCount, transactionsPerCard)
     */
    public function simulateBulkFeedFile(string $type, string $networkReference, array $fields = [], ?string $correlationId = null): void
    {
        $kind = strtolower(trim($type));
        if (!in_array($kind, self::BULK_FEED_FILE_TYPES, true)) {
            throw new ApiValueException(sprintf('type must be one of %s, not %s', implode(', ', self::BULK_FEED_FILE_TYPES), var_export($type, true)));
        }
        $params = ['networkReference' => $networkReference] + $fields;
        match ($kind) {
            'gl' => $this->simulateBulkFeedFileGl($params, $correlationId),
            'smartdata' => $this->simulateBulkFeedFileSmartdata($params, $correlationId),
            'vbds' => $this->simulateBulkFeedFileVbds($params, $correlationId),
            'vcf' => $this->simulateBulkFeedFileVcf($params, $correlationId),
        };
    }

    /**
     * $value when it is a $class; the generated method's other return types are error bodies, which
     * the transport throws as exceptions before they get here.
     *
     * @template M of object
     * @param class-string<M> $class
     * @return M
     */
    private static function expect(string $class, mixed $value): object
    {
        if (!$value instanceof $class) {
            throw new \Astrada\Exceptions\ResponseValidationException(sprintf(
                'Expected a %s, got %s', (new \ReflectionClass($class))->getShortName(), get_debug_type($value)));
        }
        return $value;
    }

    /**
     * @template T
     * @param callable(): T $call
     * @return T
     */
    private function run(?string $correlationId, callable $call): mixed
    {
        return $this->transport->with(['correlationId' => $correlationId], $call);
    }
}
