<?php

declare(strict_types=1);

namespace Astrada\Resources;

use Astrada\Api\CardVerificationApi;
use Astrada\Internal\Pages;
use Astrada\Internal\Params;
use Astrada\Model;
use Astrada\Page;

/**
 * Card verifications (3-D Secure): $client->cardVerifications. One page per card.
 *
 * @extends Resource<CardVerificationApi>
 */
final class CardVerifications extends Resource
{
    /** @return Page<Model\CardVerification> */
    public function list(string $cardId, ?string $state = null, ?string $correlationId = null): Page
    {
        $id = Params::id('cardId', $cardId);
        return $this->run($correlationId, fn () => Pages::page($this->api->listCardVerifications($id, $state)));
    }

    /** @return \Generator<int, Model\CardVerification> */
    public function listAll(string $cardId, ?string $state = null, ?string $correlationId = null): \Generator
    {
        // The list takes no cursor (one page per card), so a next link could only repeat this page.
        yield from $this->list($cardId, $state, $correlationId)->items;
    }

    public function get(string $verificationId, ?string $correlationId = null): Model\CardVerification
    {
        $id = Params::id('verificationId', $verificationId);
        return self::expect(Model\CardVerification::class, $this->run($correlationId, fn () => $this->api->getCardVerification($id)));
    }

    /** @param Model\CardVerificationUnlockParams|array<string, mixed> $params */
    public function unlockAttempts(Model\CardVerificationUnlockParams|array $params, ?string $correlationId = null): Model\CardVerificationUnlockResult
    {
        $body = Params::body(Model\CardVerificationUnlockParams::class, $params);
        return self::expect(Model\CardVerificationUnlockResult::class, $this->run($correlationId, fn () => $this->api->unlockCardVerificationAttempts($body)));
    }
}
