<?php

namespace App\Services\Billing;

use App\Enums\CreditTransactionType;
use App\Models\CreditTransaction;
use App\Models\User;
use Laravel\Cashier\Cashier;

/**
 * Turns Stripe billing events into credit grants. Every grant is keyed to a
 * Stripe object ID, so webhooks and checkout redirects can both call these
 * methods safely.
 */
class BillingFulfillmentService
{
    public function __construct(
        protected CreditLedgerService $ledger,
        protected PlanCatalog $catalog,
    ) {}

    /**
     * Grant credits for a completed one-time credit pack checkout.
     *
     * @param  array<string, mixed>  $session  A Stripe Checkout Session as an array.
     */
    public function fulfillCheckoutSession(array $session): ?CreditTransaction
    {
        if (($session['mode'] ?? null) !== 'payment'
            || ($session['payment_status'] ?? null) !== 'paid'
            || ($session['metadata']['type'] ?? null) !== 'credit_pack') {
            return null;
        }

        $user = $this->findUser($session['customer'] ?? null);
        $pack = $this->catalog->pack((string) ($session['metadata']['pack'] ?? ''));

        if ($user === null || $pack === null) {
            return null;
        }

        return $this->ledger->grantPurchasedCredits(
            $user,
            $pack['credits'],
            CreditTransactionType::PackPurchase,
            'checkout:'.$session['id'],
            "{$pack['name']} · ".number_format($pack['credits']).' credits',
        );
    }

    /**
     * Grant the monthly allowance for a paid subscription invoice.
     *
     * New subscriptions and renewals reset the allowance. Upgrade invoices add
     * credits in proportion to the prorated amount paid.
     *
     * @param  array<string, mixed>  $invoice  A Stripe Invoice as an array.
     */
    public function fulfillInvoice(array $invoice): ?CreditTransaction
    {
        if (($invoice['status'] ?? null) !== 'paid' || $this->subscriptionIdFor($invoice) === null) {
            return null;
        }

        $user = $this->findUser($invoice['customer'] ?? null);
        $plan = $this->planForInvoice($invoice);

        if ($user === null || $plan === null) {
            return null;
        }

        $reference = 'invoice:'.$invoice['id'];

        return match ($invoice['billing_reason'] ?? null) {
            'subscription_create', 'subscription_cycle' => $this->ledger->grantPlanAllowance(
                $user,
                $plan['monthly_credits'],
                $reference,
                "{$plan['name']} monthly allowance",
            ),
            'subscription_update' => $this->grantUpgradeCredits($user, $plan, (int) ($invoice['amount_paid'] ?? 0), $reference),
            default => null,
        };
    }

    /**
     * Expire the remaining allowance once a subscription has fully ended.
     *
     * @param  array<string, mixed>  $subscription  A Stripe Subscription as an array.
     */
    public function handleSubscriptionDeleted(array $subscription): ?CreditTransaction
    {
        $user = $this->findUser($subscription['customer'] ?? null);

        if ($user === null) {
            return null;
        }

        return $this->ledger->expirePlanCredits($user, 'subscription_deleted:'.$subscription['id'], 'Plan ended');
    }

    /**
     * @param  array{key: string, name: string, price: int, monthly_credits: int}  $plan
     */
    protected function grantUpgradeCredits(User $user, array $plan, int $amountPaid, string $reference): ?CreditTransaction
    {
        if ($amountPaid <= 0 || $plan['price'] <= 0) {
            return null;
        }

        $credits = (int) floor($amountPaid / $plan['price'] * $plan['monthly_credits']);

        if ($credits <= 0) {
            return null;
        }

        return $this->ledger->addPlanCredits($user, $credits, $reference, "Upgrade to {$plan['name']} (prorated)");
    }

    /**
     * Find the plan an invoice bills for, using the positive (newly charged) plan line.
     *
     * @param  array<string, mixed>  $invoice
     * @return array{key: string, name: string, price: int, monthly_credits: int}|null
     */
    protected function planForInvoice(array $invoice): ?array
    {
        foreach ($invoice['lines']['data'] ?? [] as $line) {
            if (($line['amount'] ?? 0) < 0) {
                continue;
            }

            $priceId = $line['pricing']['price_details']['price']
                ?? (is_array($line['price'] ?? null) ? $line['price']['id'] : ($line['price'] ?? null));

            if ($plan = $this->catalog->planForPriceId($priceId)) {
                return $plan;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $invoice
     */
    protected function subscriptionIdFor(array $invoice): ?string
    {
        $subscription = $invoice['parent']['subscription_details']['subscription']
            ?? $invoice['subscription']
            ?? null;

        return is_array($subscription) ? ($subscription['id'] ?? null) : $subscription;
    }

    protected function findUser(mixed $customer): ?User
    {
        $customerId = is_array($customer) ? ($customer['id'] ?? null) : $customer;

        if (! is_string($customerId) || $customerId === '') {
            return null;
        }

        $user = Cashier::findBillable($customerId);

        return $user instanceof User ? $user : null;
    }
}
