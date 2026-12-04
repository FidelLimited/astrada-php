<?php

declare(strict_types=1);

namespace Astrada\Exceptions;

use Astrada\Webhook\WebhookEvent;

/**
 * A delivery whose signature checks but whose body is not JSON. It came from Astrada and a retry
 * would send the same bytes, so keep it and answer 2xx: catch it before WebhookVerificationException,
 * which it also is.
 *
 * getEvent()->raw and getEvent()->data are the body as received (a string), because there is no
 * parsed JSON to give. getEvent()->unreadable is true and getEvent()->unreadableProblem says the
 * body is not JSON.
 */
class WebhookNotJsonException extends WebhookVerificationException
{
    public function __construct(private readonly WebhookEvent $event)
    {
        parent::__construct(sprintf('The %sdelivery %s is signed, but its body is not JSON',
            $event->type !== null && $event->type !== '' ? $event->type . ' ' : '', $event->id));
    }

    public function getEvent(): WebhookEvent
    {
        return $this->event;
    }
}
