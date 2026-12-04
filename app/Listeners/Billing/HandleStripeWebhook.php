<?php

namespace App\Listeners\Billing;

use App\Services\Billing\BillingFulfillmentService;
use Laravel\Cashier\Events\WebhookReceived;

class HandleStripeWebhook
{
    public function __construct(protected BillingFulfillmentService $fulfillment) {}

    /**
     * Grant or expire story credits in response to Stripe billing events.
     */
    public function handle(WebhookReceived $event): void
    {
        $object = $event->payload['data']['object'] ?? null;

        if (! is_array($object)) {
            return;
        }

        match ($event->payload['type'] ?? null) {
            'checkout.session.completed', 'checkout.session.async_payment_succeeded' => $this->fulfillment->fulfillCheckoutSession($object),
            'invoice.paid' => $this->fulfillment->fulfillInvoice($object),
            'customer.subscription.deleted' => $this->fulfillment->handleSubscriptionDeleted($object),
            default => null,
        };
    }
}
