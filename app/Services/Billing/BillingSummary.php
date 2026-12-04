<?php

namespace App\Services\Billing;

use App\Models\User;
use Carbon\Carbon;
use Laravel\Cashier\Subscription;
use Throwable;

class BillingSummary
{
    public function __construct(
        protected PlanCatalog $catalog,
        protected CheckoutService $checkout,
    ) {}

    /**
     * Lightweight credit summary shared with every page. Makes no Stripe API calls.
     *
     * @return array{total: int, plan: int, purchased: int, books_remaining: int, plan_key: string|null, plan_name: string|null, status: string, exempt: bool}
     */
    public function credits(User $user): array
    {
        $subscription = $this->checkout->activeSubscription($user);
        $plan = $subscription ? $this->catalog->planForPriceIdSafely($subscription->stripe_price) : null;

        return [
            'total' => $user->totalCredits(),
            'plan' => (int) $user->plan_credits,
            'purchased' => max(0, (int) $user->purchased_credits),
            'books_remaining' => intdiv($user->totalCredits(), max(1, (int) config('billing.credits_per_book'))),
            'plan_key' => $plan['key'] ?? null,
            'plan_name' => $plan['name'] ?? null,
            'status' => $this->status($subscription),
            'exempt' => $user->isBillingExempt(),
        ];
    }

    /**
     * Full subscription details for the billing center, including the next renewal date from Stripe.
     *
     * @return array{plan_key: string|null, plan_name: string|null, price_formatted: string|null, monthly_credits: int|null, status: string, renews_at: string|null, ends_at: string|null}
     */
    public function subscription(User $user): array
    {
        $subscription = $this->checkout->activeSubscription($user);
        $plan = $subscription ? $this->catalog->planForPriceIdSafely($subscription->stripe_price) : null;

        return [
            'plan_key' => $plan['key'] ?? null,
            'plan_name' => $plan['name'] ?? null,
            'price_formatted' => $plan ? $this->catalog->formatCents($plan['price']) : null,
            'monthly_credits' => $plan['monthly_credits'] ?? null,
            'status' => $this->status($subscription),
            'renews_at' => $subscription && ! $subscription->onGracePeriod() ? $this->currentPeriodEnd($subscription)?->toIso8601String() : null,
            'ends_at' => $subscription?->ends_at?->toIso8601String(),
        ];
    }

    protected function status(?Subscription $subscription): string
    {
        return match (true) {
            $subscription === null => 'none',
            $subscription->onGracePeriod() => 'cancelling',
            $subscription->pastDue() => 'past_due',
            default => 'active',
        };
    }

    protected function currentPeriodEnd(Subscription $subscription): ?Carbon
    {
        try {
            $stripeSubscription = $subscription->asStripeSubscription();
            $periodEnd = $stripeSubscription->items->data[0]->current_period_end ?? $stripeSubscription->current_period_end ?? null;

            return $periodEnd ? Carbon::createFromTimestamp($periodEnd) : null;
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }
}
