<?php

declare(strict_types=1);

namespace Astrada\Exceptions;

/**
 * The webhook-event-type header names a type whose body shape this body does not have.
 *
 * The signature covers the delivery's id, timestamp and body, not that header. A body with a
 * top-level `eventType` names its type under the signature: the delivery is dispatched on it, and
 * a header that disagrees is refused (getSignedEventType() is the body's). A body without it is
 * checked against the shape of the type the header names, and a signed body sent again under
 * another type is refused; a `.created` and an `.updated` of one resource look the same, so the
 * header chooses between those.
 *
 * Catch it before WebhookVerificationException, keep the raw body, the headers and the message, then
 * answer 2xx: Astrada's retry would send the same delivery, so a retry cannot fix it, and after a
 * 2xx the event is not sent again (the kept copy is all there is of it).
 */
class WebhookEventTypeMismatchException extends WebhookVerificationException
{
    public function __construct(private readonly string $eventType, private readonly ?string $signedEventType = null)
    {
        parent::__construct($signedEventType !== null
            ? sprintf("The webhook-event-type header says %s but the signed body's eventType is %s", $eventType, $signedEventType)
            : sprintf('The body does not have the shape of a %s event (webhook-event-type is not signed)', $eventType));
    }

    public function getEventType(): string
    {
        return $this->eventType;
    }

    public function getSignedEventType(): ?string
    {
        return $this->signedEventType;
    }
}
