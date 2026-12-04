<?php

declare(strict_types=1);

namespace Astrada\Exceptions;

/**
 * The delivery must be rejected: a bad signature, a stale timestamp or missing webhook headers
 * (answer 400). Two subclasses are handled differently: WebhookEventTypeMismatchException (keep a copy,
 * then answer 2xx) and WebhookNotJsonException (keep it, then answer 2xx); catch them first.
 */
class WebhookVerificationException extends AstradaException
{
}
