<?php

namespace App\Services\Billing;

use Laravel\Cashier\Http\Controllers\WebhookController;

/**
 * Reuses Cashier's own subscription persistence so a completed Checkout can be
 * recorded immediately, without waiting for the webhook to arrive.
 */
class CashierSubscriptionSynchronizer extends WebhookController
{
    /**
     * @param  array<string, mixed>  $subscription  A Stripe subscription object as an array.
     */
    public function sync(array $subscription): void
    {
        $this->handleCustomerSubscriptionCreated(['data' => ['object' => $subscription]]);
    }
}
