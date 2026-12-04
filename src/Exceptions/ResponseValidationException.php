<?php

declare(strict_types=1);

namespace Astrada\Exceptions;

/**
 * A successful answer (2xx) that this SDK version cannot read into its models: the API sent a shape
 * the definition does not describe. The message says what did not fit.
 */
class ResponseValidationException extends ApiException
{
    public function __construct(string $problem, int $status = 0, ?string $body = null, ?\Throwable $previous = null)
    {
        parent::__construct($status, $problem, $body, [], null, null, null, $previous);
    }

    protected function readBody(): void
    {
        // The body is a resource, not an error body: its title or code fields are not the error's.
    }
}
