<?php

declare(strict_types=1);

namespace Astrada\Http;

/**
 * The status and headers of the API's answer to the last call a Client made
 * ($client->lastResponse()): for the request id to quote to support, and for whether a create was
 * answered from its idempotency record.
 */
final class ResponseInfo
{
    /**
     * @param array<string, array<string>> $headers
     */
    public function __construct(
        public readonly int $status,
        public readonly array $headers,
        public readonly ?string $correlationId,
    ) {
    }

    /** A header's value (names match in any case), or null. */
    public function header(string $name): ?string
    {
        foreach ($this->headers as $key => $values) {
            if (strtolower((string) $key) === strtolower($name)) {
                return $values === [] ? null : implode(', ', $values);
            }
        }
        return null;
    }

    /**
     * True when the API answered a create from its idempotency record (the
     * `Idempotent-Replayed: true` header): the object was made by an earlier call with the same
     * key, not by this one.
     */
    public function idempotentReplayed(): bool
    {
        return strtolower(trim($this->header(IdempotencyPolicy::REPLAYED_HEADER) ?? '')) === 'true';
    }

    /** The request id the API answered with, if any (quote it to Astrada support). */
    public function requestId(): ?string
    {
        return $this->header('x-amzn-requestid') ?? $this->header('x-request-id');
    }
}
