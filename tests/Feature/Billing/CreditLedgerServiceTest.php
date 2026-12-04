<?php

namespace Tests\Feature\Billing;

use App\Enums\CreditTransactionType;
use App\Models\User;
use App\Services\Billing\CreditLedgerService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Billing\Concerns\InteractsWithBilling;
use Tests\TestCase;

class CreditLedgerServiceTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithBilling;

    protected CreditLedgerService $ledger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBilling();
        $this->ledger = app(CreditLedgerService::class);
    }

    public function test_spend_draws_from_plan_credits_before_purchased_credits(): void
    {
        $user = User::factory()->withCredits(planCredits: 3, purchasedCredits: 10)->create();

        $transaction = $this->ledger->spend($user, 5, 'Illustration');

        $this->assertSame(-3, $transaction->plan_amount);
        $this->assertSame(-2, $transaction->purchased_amount);
        $this->assertSame(0, $user->plan_credits);
        $this->assertSame(8, $user->purchased_credits);
        $this->assertSame(8, $user->totalCredits());
        $this->assertSame(CreditTransactionType::Spend, $transaction->type);
    }

    public function test_spend_can_overrun_purchased_credits_without_negative_total(): void
    {
        $user = User::factory()->withCredits(planCredits: 0, purchasedCredits: 2)->create();

        $this->ledger->spend($user, 5, 'Illustration');

        $this->assertSame(-3, $user->purchased_credits);
        $this->assertSame(0, $user->totalCredits());
        $this->assertFalse($user->canAffordCredits(1));
    }

    public function test_entries_with_the_same_reference_are_only_applied_once(): void
    {
        $user = User::factory()->withCredits(purchasedCredits: 20)->create();

        $first = $this->ledger->spend($user, 5, 'Illustration', 'image:abc');
        $second = $this->ledger->spend($user, 5, 'Illustration', 'image:abc');

        $this->assertTrue($first->is($second));
        $this->assertSame(15, $user->totalCredits());
        $this->assertSame(1, $user->creditTransactions()->count());
    }

    public function test_plan_allowance_replaces_unused_allowance_and_keeps_purchased_credits(): void
    {
        $user = User::factory()->withCredits(planCredits: 120, purchasedCredits: 40)->create();

        $this->ledger->grantPlanAllowance($user, 400, 'invoice:in_1', 'Storyteller monthly allowance');

        $this->assertSame(400, $user->plan_credits);
        $this->assertSame(40, $user->purchased_credits);
        $this->assertDatabaseHas('credit_transactions', [
            'user_id' => $user->id,
            'type' => CreditTransactionType::PlanExpiry->value,
            'plan_amount' => -120,
            'reference' => 'invoice:in_1:expiry',
        ]);
        $this->assertDatabaseHas('credit_transactions', [
            'user_id' => $user->id,
            'type' => CreditTransactionType::PlanGrant->value,
            'plan_amount' => 400,
            'plan_balance_after' => 400,
            'purchased_balance_after' => 40,
        ]);
    }

    public function test_expiring_plan_credits_with_an_empty_allowance_writes_nothing(): void
    {
        $user = User::factory()->withCredits(purchasedCredits: 10)->create();

        $this->assertNull($this->ledger->expirePlanCredits($user, 'subscription_deleted:sub_1'));
        $this->assertSame(0, $user->creditTransactions()->count());
    }

    public function test_spending_zero_credits_is_ignored(): void
    {
        $user = User::factory()->withCredits(purchasedCredits: 10)->create();

        $this->assertNull($this->ledger->spend($user, 0, 'Nothing'));
        $this->assertSame(10, $user->fresh()->totalCredits());
    }
}
