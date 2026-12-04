<?php

declare(strict_types=1);

namespace Astrada\Exceptions;

/**
 * The base of every error this SDK throws: catch it to handle them all.
 *
 * An error answer from the API (ApiException and its subclasses) carries the HTTP status, the problem
 * code, title, detail, validation items and raw body; on other errors (a value refused before
 * sending, a sandbox call on a production client) they keep these defaults.
 */
class AstradaException extends \RuntimeException
{
    /** The HTTP status, or 0 when no answer arrived (or the error is not an API answer). */
    public function getStatus(): int
    {
        return 0;
    }

    /** The problem code from the error body (`code`, else `errorCode`), such as IDEMPOTENCY_KEY_IN_FLIGHT. */
    public function getErrorCode(): ?string
    {
        return null;
    }

    public function getTitle(): ?string
    {
        return null;
    }

    public function getDetail(): ?string
    {
        return null;
    }

    /**
     * The validation problems of a 400 or 422 (each with `instance`, `title`, `detail`), else [].
     *
     * @return list<array<string, mixed>>
     */
    public function getItems(): array
    {
        return [];
    }

    /** The error body as parsed JSON (arrays), or the text when it is not JSON; null without a body. */
    public function getRaw(): mixed
    {
        return null;
    }

    /** The x-correlation-id the call was sent with; null when the error happened before a call was sent. */
    public function getCorrelationId(): ?string
    {
        return null;
    }

    /** The id the API gave the request (x-amzn-requestid); quote it to Astrada support. */
    public function getRequestId(): ?string
    {
        return null;
    }

    /** The seconds the API asked to wait before trying again (Retry-After), or null. */
    public function getRetryAfterSeconds(): ?float
    {
        return null;
    }
}
