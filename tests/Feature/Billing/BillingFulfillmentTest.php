<?php

namespace Tests\Feature\Billing;

use App\Enums\CreditTransactionType;
use App\Models\User;
use App\Services\Billing\BillingFulfillmentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\Feature\Billing\Concerns\InteractsWithBilling;
use Tests\TestCase;

class BillingFulfillmentTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithBilling;

    protected BillingFulfillmentService $fulfillment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBilling();
        $this->fulfillment = app(BillingFulfillmentService::class);
    }

    public function test_paid_invoice_webhook_grants_the_monthly_allowance_once(): void
    {
        $user = $this->customer(planCredits: 0, purchasedCredits: 25);
        $invoice = $this->invoice($user, 'storyteller', 'subscription_create');

        $this->postJson(route('cashier.webhook'), ['type' => 'invoice.paid', 'data' => ['object' => $invoice]])->assertOk();
        $this->postJson(route('cashier.webhook'), ['type' => 'invoice.paid', 'data' => ['object' => $invoice]])->assertOk();

        $user->refresh();
        $this->assertSame(config('billing.plans.storyteller.monthly_credits'), $user->plan_credits);
        $this->assertSame(25, $user->purchased_credits);
        $this->assertSame(1, $user->creditTransactions()->where('type', CreditTransactionType::PlanGrant)->count());
    }

    public function test_renewal_invoice_resets_the_allowance(): void
    {
        $user = $this->customer(planCredits: 37);

        $this->fulfillment->fulfillInvoice($this->invoice($user, 'family', 'subscription_cycle'));

        $user->refresh();
        $this->assertSame(config('billing.plans.family.monthly_credits'), $user->plan_credits);
        $this->assertDatabaseHas('credit_transactions', [
            'user_id' => $user->id,
            'type' => CreditTransactionType::PlanExpiry->value,
            'plan_amount' => -37,
        ]);
    }

    public function test_upgrade_invoice_adds_prorated_credits(): void
    {
        $user = $this->customer(planCredits: 100);
        $family = config('billing.plans.family');
        $amountPaid = intdiv($family['price'], 2);
        $invoice = $this->invoice($user, 'family', 'subscription_update', amountPaid: $amountPaid);

        $this->fulfillment->fulfillInvoice($invoice);

        $expectedBonus = (int) floor($amountPaid / $family['price'] * $family['monthly_credits']);
        $this->assertSame(100 + $expectedBonus, $user->fresh()->plan_credits);
    }

    public function test_unpaid_or_non_subscription_invoices_are_ignored(): void
    {
        $user = $this->customer();

        $unpaid = $this->invoice($user, 'storyteller', 'subscription_create', status: 'open');
        $oneOff = $this->invoice($user, 'storyteller', 'subscription_create');
        $oneOff['parent'] = null;

        $this->assertNull($this->fulfillment->fulfillInvoice($unpaid));
        $this->assertNull($this->fulfillment->fulfillInvoice($oneOff));
        $this->assertSame(0, $user->fresh()->totalCredits());
    }

    public function test_paid_credit_pack_checkout_grants_purchased_credits_once(): void
    {
        $user = $this->customer(planCredits: 10);
        $session = $this->packSession($user, 'small');

        $this->postJson(route('cashier.webhook'), ['type' => 'checkout.session.completed', 'data' => ['object' => $session]])->assertOk();
        $this->fulfillment->fulfillCheckoutSession($session);

        $user->refresh();
        $this->assertSame(config('billing.packs.small.credits'), $user->purchased_credits);
        $this->assertSame(10, $user->plan_credits);
        $this->assertSame(1, $user->creditTransactions()->where('type', CreditTransactionType::PackPurchase)->count());
    }

    public function test_unpaid_checkout_sessions_are_ignored(): void
    {
        $user = $this->customer();
        $session = $this->packSession($user, 'large');
        $session['payment_status'] = 'unpaid';

        $this->assertNull($this->fulfillment->fulfillCheckoutSession($session));
        $this->assertSame(0, $user->fresh()->totalCredits());
    }

    public function test_deleted_subscription_expires_the_remaining_allowance(): void
    {
        $user = $this->customer(planCredits: 150, purchasedCredits: 30);

        $this->postJson(route('cashier.webhook'), [
            'type' => 'customer.subscription.deleted',
            'data' => ['object' => ['id' => 'sub_'.Str::random(10), 'customer' => $user->stripe_id, 'items' => ['data' => []]]],
        ])->assertOk();

        $user->refresh();
        $this->assertSame(0, $user->plan_credits);
        $this->assertSame(30, $user->purchased_credits);
    }

    public function test_events_for_unknown_customers_are_ignored(): void
    {
        $invoice = $this->invoice($this->customer(), 'storyteller', 'subscription_create');
        $invoice['customer'] = 'cus_unknown_'.Str::random(8);

        $this->assertNull($this->fulfillment->fulfillInvoice($invoice));
    }

    protected function customer(int $planCredits = 0, int $purchasedCredits = 0): User
    {
        return User::factory()
            ->withCredits($planCredits, $purchasedCredits)
            ->create(['stripe_id' => 'cus_test_'.Str::random(12)]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function invoice(User $user, string $planKey, string $billingReason, ?int $amountPaid = null, string $status = 'paid'): array
    {
        $plan = config("billing.plans.{$planKey}");

        return [
            'id' => 'in_'.Str::random(14),
            'object' => 'invoice',
            'customer' => $user->stripe_id,
            'status' => $status,
            'billing_reason' => $billingReason,
            'amount_paid' => $amountPaid ?? $plan['price'],
            'parent' => ['subscription_details' => ['subscription' => 'sub_'.Str::random(10)]],
            'lines' => ['data' => [[
                'amount' => $amountPaid ?? $plan['price'],
                'pricing' => ['price_details' => ['price' => $this->priceIdFor($plan['lookup_key'])]],
            ]]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function packSession(User $user, string $packKey): array
    {
        $pack = config("billing.packs.{$packKey}");

        return [
            'id' => 'cs_test_'.Str::random(14),
            'object' => 'checkout.session',
            'mode' => 'payment',
            'payment_status' => 'paid',
            'customer' => $user->stripe_id,
            'metadata' => ['type' => 'credit_pack', 'pack' => $packKey, 'credits' => (string) $pack['credits'], 'user_id' => $user->id],
        ];
    }
}
