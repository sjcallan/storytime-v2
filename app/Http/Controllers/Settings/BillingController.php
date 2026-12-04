<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\Billing\PurchaseCreditPackRequest;
use App\Http\Requests\Settings\Billing\SubscribeRequest;
use App\Http\Requests\Settings\Billing\SwapPlanRequest;
use App\Models\CreditTransaction;
use App\Services\Billing\BillingFulfillmentService;
use App\Services\Billing\BillingSummary;
use App\Services\Billing\CashierSubscriptionSynchronizer;
use App\Services\Billing\CheckoutService;
use App\Services\Billing\PlanCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Cashier\Cashier;
use Laravel\Cashier\Exceptions\IncompletePayment;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

class BillingController extends Controller
{
    public function __construct(
        protected CheckoutService $checkout,
        protected PlanCatalog $catalog,
        protected BillingSummary $summary,
    ) {}

    /**
     * Show the billing center.
     */
    public function show(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('settings/Billing', [
            'credits' => $this->summary->credits($user),
            'subscription' => $this->summary->subscription($user),
            'pricing' => $this->catalog->toFrontend(),
            'transactions' => $user->creditTransactions()
                ->latest()
                ->limit(25)
                ->get()
                ->map(fn (CreditTransaction $transaction) => [
                    'id' => $transaction->id,
                    'type' => $transaction->type->value,
                    'type_label' => $transaction->type->label(),
                    'description' => $transaction->description,
                    'amount' => $transaction->amount,
                    'balance_after' => max(0, $transaction->plan_balance_after + $transaction->purchased_balance_after),
                    'created_at' => $transaction->created_at?->toIso8601String(),
                ]),
            'hasPaymentMethod' => $user->hasStripeId() && $user->hasDefaultPaymentMethod(),
            'status' => $request->session()->get('status'),
            'error' => $request->session()->get('error'),
        ]);
    }

    /**
     * Start a subscription, or change plans when one already exists.
     */
    public function subscribe(SubscribeRequest $request): SymfonyResponse
    {
        $user = $request->user();

        if ($this->checkout->activeSubscription($user) !== null) {
            return $this->changePlan($request, $request->validated('plan'));
        }

        return $this->redirectToStripe(fn () => $this->checkout->subscriptionCheckout($user, $request->validated('plan'))->url);
    }

    /**
     * Buy a one-time credit pack through Stripe Checkout.
     */
    public function purchasePack(PurchaseCreditPackRequest $request): SymfonyResponse
    {
        return $this->redirectToStripe(fn () => $this->checkout->packCheckout($request->user(), $request->validated('pack'))->url);
    }

    /**
     * Change to a different monthly plan.
     */
    public function swap(SwapPlanRequest $request): RedirectResponse
    {
        return $this->changePlan($request, $request->validated('plan'));
    }

    /**
     * Cancel the plan at the end of the current billing period.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $this->checkout->cancel($request->user());

        return back()->with('status', 'subscription-cancelled');
    }

    /**
     * Resume a cancelled plan before it ends.
     */
    public function resume(Request $request): RedirectResponse
    {
        $this->checkout->resume($request->user());

        return back()->with('status', 'subscription-resumed');
    }

    /**
     * Open the Stripe customer portal to manage payment methods and billing details.
     */
    public function portal(Request $request): SymfonyResponse
    {
        return $this->redirectToStripe(fn () => $this->checkout->portalUrl($request->user()));
    }

    /**
     * Return from Stripe Checkout. Fulfils immediately so credits appear without waiting for the webhook.
     */
    public function checkoutSuccess(
        Request $request,
        BillingFulfillmentService $fulfillment,
        CashierSubscriptionSynchronizer $subscriptionSynchronizer,
    ): RedirectResponse {
        $user = $request->user();
        $sessionId = (string) $request->query('session_id', '');

        if ($sessionId === '' || ! $user->hasStripeId()) {
            return to_route('billing.show');
        }

        try {
            $session = Cashier::stripe()->checkout->sessions->retrieve($sessionId, [
                'expand' => ['subscription', 'subscription.latest_invoice'],
            ]);

            if ($session->customer !== $user->stripe_id) {
                return to_route('billing.show');
            }

            if ($session->mode === 'subscription' && $session->subscription) {
                $subscriptionSynchronizer->sync($session->subscription->toArray());

                if ($session->subscription->latest_invoice) {
                    $fulfillment->fulfillInvoice($session->subscription->latest_invoice->toArray());
                }

                return to_route('billing.show')->with('status', 'subscription-started');
            }

            $fulfillment->fulfillCheckoutSession($session->toArray());
        } catch (Throwable $exception) {
            report($exception);

            return to_route('billing.show')->with('status', 'checkout-processing');
        }

        return to_route('billing.show')->with('status', 'credits-added');
    }

    protected function changePlan(Request $request, string $planKey): RedirectResponse
    {
        try {
            $this->checkout->swapPlan($request->user(), $planKey);
        } catch (IncompletePayment) {
            return back()->with('error', 'Your bank needs to confirm the upgrade payment. Update your payment method and try again.');
        }

        return back()->with('status', 'plan-changed');
    }

    /**
     * @param  callable(): string  $resolveUrl
     */
    protected function redirectToStripe(callable $resolveUrl): SymfonyResponse
    {
        try {
            return Inertia::location($resolveUrl());
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'We could not reach our payment provider. Please try again in a moment.');
        }
    }
}
