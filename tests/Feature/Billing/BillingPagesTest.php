<?php

namespace Tests\Feature\Billing;

use App\Models\CreditTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Billing\Concerns\InteractsWithBilling;
use Tests\TestCase;

class BillingPagesTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithBilling;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBilling();
    }

    public function test_billing_center_shows_balance_plans_and_recent_activity(): void
    {
        $user = User::factory()->withCredits(planCredits: 100, purchasedCredits: 20)->create();
        CreditTransaction::factory()->spend(5)->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('billing.show'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/Billing')
                ->where('credits.total', 120)
                ->where('credits.plan', 100)
                ->where('credits.purchased', 20)
                ->where('credits.status', 'none')
                ->where('subscription.status', 'none')
                ->has('pricing.plans', count(config('billing.plans')))
                ->has('pricing.packs', count(config('billing.packs')))
                ->has('transactions', 1)
                ->where('hasPaymentMethod', false)
                ->where('auth.credits.total', 120)
            );
    }

    public function test_billing_center_requires_authentication(): void
    {
        $this->get(route('billing.show'))->assertRedirect(route('login'));
    }

    public function test_invoices_page_renders_without_a_stripe_customer(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('invoices.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/Invoices')
                ->has('invoices', 0)
                ->where('error', null)
            );
    }

    public function test_subscribing_rejects_unknown_plans(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('billing.show'))
            ->post(route('billing.subscribe'), ['plan' => 'enterprise'])
            ->assertRedirect(route('billing.show'))
            ->assertSessionHasErrors('plan');
    }

    public function test_buying_a_pack_rejects_unknown_packs(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('billing.show'))
            ->post(route('billing.packs.purchase'), ['pack' => 'mega'])
            ->assertSessionHasErrors('pack');
    }

    public function test_swapping_plans_requires_an_active_subscription(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('billing.show'))
            ->patch(route('billing.swap'), ['plan' => 'family'])
            ->assertSessionHasErrors('plan');
    }

    public function test_checkout_success_without_a_session_returns_to_billing(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('billing.checkout.success'))
            ->assertRedirect(route('billing.show'));
    }

    public function test_homepage_includes_public_pricing(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('pricing.trial_credits', config('billing.trial_credits'))
                ->has('pricing.plans', count(config('billing.plans')))
                ->has('pricing.packs', count(config('billing.packs')))
            );
    }
}
