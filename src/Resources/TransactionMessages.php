<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Api\TransactionMessagesApi;
use Astrada\Internal\Params;
use Astrada\Model;

/**
 * Transaction messages: $client->transactionMessages.
 *
 * @extends Resource<TransactionMessagesApi>
 */
final class TransactionMessages extends Resource
{
    public function get(string $transactionMessageId, ?string $correlationId = null): Model\TransactionMessage
    {
        $id = Params::id('transactionMessageId', $transactionMessageId);
        return self::expect(Model\TransactionMessage::class, $this->run($correlationId, fn () => $this->api->getTransactionMessage($id)));
    }

    public function getRaw(string $transactionMessageId, ?string $correlationId = null): Model\RawTransactionMessage
    {
        $id = Params::id('transactionMessageId', $transactionMessageId);
        return self::expect(Model\RawTransactionMessage::class, $this->run($correlationId, fn () => $this->api->getRawTransactionMessage($id)));
    }
}
