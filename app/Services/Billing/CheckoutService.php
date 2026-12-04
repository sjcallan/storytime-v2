<?php

namespace App\Services\Billing;

use App\Models\User;
use InvalidArgumentException;
use Laravel\Cashier\Checkout;
use Laravel\Cashier\Subscription;

class CheckoutService
{
    public function __construct(
        protected PlanCatalog $catalog,
        protected StripeCatalogSync $catalogSync,
    ) {}

    /**
     * Start a Stripe Checkout session for a monthly plan.
     */
    public function subscriptionCheckout(User $user, string $planKey): Checkout
    {
        $plan = $this->catalog->plan($planKey) ?? throw new InvalidArgumentException("Unknown plan [{$planKey}].");

        return $user->newSubscription($this->subscriptionType(), $this->catalog->priceId($plan['lookup_key']))
            ->withMetadata(['plan' => $plan['key'], 'user_id' => (string) $user->id])
            ->allowPromotionCodes()
            ->checkout([
                'success_url' => route('billing.checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('billing.show'),
                'metadata' => ['type' => 'subscription', 'plan' => $plan['key'], 'user_id' => (string) $user->id],
            ]);
    }

    /**
     * Start a Stripe Checkout session for a one-time credit pack. An invoice is created so it appears in the invoice history.
     */
    public function packCheckout(User $user, string $packKey): Checkout
    {
        $pack = $this->catalog->pack($packKey) ?? throw new InvalidArgumentException("Unknown credit pack [{$packKey}].");

        $metadata = [
            'type' => 'credit_pack',
            'pack' => $pack['key'],
            'credits' => (string) $pack['credits'],
            'user_id' => (string) $user->id,
        ];

        return $user->checkout([$this->catalog->priceId($pack['lookup_key']) => 1], [
            'success_url' => route('billing.checkout.success').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('billing.show'),
            'allow_promotion_codes' => true,
            'metadata' => $metadata,
            'invoice_creation' => [
                'enabled' => true,
                'invoice_data' => [
                    'description' => "{$pack['name']} · ".number_format($pack['credits']).' story credits',
                    'metadata' => $metadata,
                ],
            ],
        ]);
    }

    /**
     * Change plans. Upgrades are invoiced immediately with proration; downgrades take effect at the next renewal price.
     */
    public function swapPlan(User $user, string $planKey): Subscription
    {
        $plan = $this->catalog->plan($planKey) ?? throw new InvalidArgumentException("Unknown plan [{$planKey}].");
        $subscription = $this->activeSubscription($user) ?? throw new InvalidArgumentException('There is no active subscription to change.');
        $currentPlan = $this->catalog->planForPriceId($subscription->stripe_price);
        $priceId = $this->catalog->priceId($plan['lookup_key']);

        if ($currentPlan !== null && $plan['price'] < $currentPlan['price']) {
            return $subscription->noProrate()->swap($priceId);
        }

        return $subscription->swapAndInvoice($priceId);
    }

    /**
     * Cancel at the end of the current billing period.
     */
    public function cancel(User $user): ?Subscription
    {
        return $this->activeSubscription($user)?->cancel();
    }

    /**
     * Resume a subscription that is cancelled but still within its grace period.
     */
    public function resume(User $user): ?Subscription
    {
        $subscription = $user->subscription($this->subscriptionType());

        return $subscription?->onGracePeriod() ? $subscription->resume() : $subscription;
    }

    /**
     * URL for the Stripe customer portal (payment methods, billing details and invoice history).
     */
    public function portalUrl(User $user): string
    {
        $user->createOrGetStripeCustomer();

        return $user->billingPortalUrl(route('billing.show'), [
            'configuration' => $this->catalogSync->portalConfigurationId(route('billing.show')),
        ]);
    }

    /**
     * The user's subscription while it is active or within its cancellation grace period.
     */
    public function activeSubscription(User $user): ?Subscription
    {
        $subscription = $user->subscription($this->subscriptionType());

        return $subscription?->valid() ? $subscription : null;
    }

    public function subscriptionType(): string
    {
        return (string) config('billing.subscription_type', 'default');
    }
}
