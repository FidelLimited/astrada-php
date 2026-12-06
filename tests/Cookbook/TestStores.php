<?php

declare(strict_types=1);

namespace Astrada\Tests\Cookbook;

use Astrada\Examples\ReceiveWebhooks\KeptDelivery;
use Astrada\Examples\ReceiveWebhooks\ReceiverStores;
use Astrada\Examples\ReceiveWebhooks\WebhookJob;
use Astrada\Tests\Support\Cookbook;

require_once Cookbook::EXAMPLES . '/01-receive-webhooks.php';

/** Stores that record each step, and can fail on request. */
final class TestStores implements ReceiverStores
{
    /** @var array<string, string> */
    public array $secrets;
    /** @var array<string, true> */
    public array $seenIds = [];
    /** @var list<WebhookJob> */
    public array $queued = [];
    /** @var list<KeptDelivery> */
    public array $kept = [];
    /** @var list<string> */
    public array $steps = [];
    public bool $queueDown = false;
    public bool $crashBeforeRecording = false;

    /** @param array<string, string>|null $secrets */
    public function __construct(?array $secrets = null)
    {
        $this->secrets = $secrets ?? [Cookbook::SUBACCOUNT => Cookbook::secret()];
    }

    public function secretFor(string $subaccountId): ?string
    {
        return $this->secrets[$subaccountId] ?? null;
    }

    public function seen(string $deliveryId): bool
    {
        return isset($this->seenIds[$deliveryId]);
    }

    public function remember(string $deliveryId): void
    {
        if ($this->crashBeforeRecording) {
            throw new \RuntimeException('crashed before recording');
        }
        $this->steps[] = 'remember ' . $deliveryId;
        $this->seenIds[$deliveryId] = true;
    }

    public function enqueue(WebhookJob $job): void
    {
        if ($this->queueDown) {
            throw new \RuntimeException('queue down');
        }
        $this->steps[] = 'enqueue ' . $job->event->id;
        $this->queued[] = $job;
    }

    public function keep(KeptDelivery $kept): void
    {
        $this->kept[] = $kept;
    }
}
