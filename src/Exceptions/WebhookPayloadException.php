<?php

declare(strict_types=1);

namespace Astrada\Exceptions;

use Astrada\Webhook\WebhookEvent;

/**
 * A signed delivery whose body does not fit the model of its event type, while a handler is
 * registered for that type (WebhookHandler::handle() throws it after the "*" handlers ran).
 * getEvent()->raw is the parsed body. Store the delivery, answer 5xx so Astrada delivers it again,
 * and read the stored copy with Webhooks::parseStored() after updating the SDK.
 */
class WebhookPayloadException extends AstradaException
{
    public function __construct(private readonly WebhookEvent $event)
    {
        $where = $event->unreadableField !== '' ? ' at ' . $event->unreadableField : '';
        parent::__construct(sprintf("The %s delivery %s does not fit this SDK's model%s: %s",
            (string) $event->type, $event->id, $where, $event->unreadableProblem !== '' ? $event->unreadableProblem : 'unreadable'));
    }

    public function getEvent(): WebhookEvent
    {
        return $this->event;
    }

    /** The path of the field that did not fit; empty when it is not known or the whole body did not fit. */
    public function getField(): string
    {
        return $this->event->unreadableField;
    }

    /** What was wrong. */
    public function getProblem(): string
    {
        return $this->event->unreadableProblem;
    }
}
