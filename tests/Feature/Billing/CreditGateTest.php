<?php

namespace Tests\Feature\Billing;

use App\Enums\BillableAction;
use App\Models\User;
use App\Services\Billing\CreditGate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Billing\Concerns\InteractsWithBilling;
use Tests\TestCase;

class CreditGateTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithBilling;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBilling();
    }

    public function test_api_requests_without_enough_credits_receive_payment_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('api.transcribe'))
            ->assertStatus(402)
            ->assertJson([
                'code' => 'insufficient_credits',
                'action' => BillableAction::Transcription->value,
                'required_credits' => BillableAction::Transcription->estimatedCredits(),
                'available_credits' => 0,
                'billing_url' => route('billing.show'),
            ]);
    }

    public function test_inertia_requests_without_enough_credits_are_redirected_to_billing(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withHeaders(['X-Inertia' => 'true', 'Accept' => 'application/json'])
            ->post(route('api.transcribe'))
            ->assertRedirect(route('billing.show'))
            ->assertSessionHas('error');
    }

    public function test_gate_checks_the_estimated_cost_of_the_action(): void
    {
        $gate = app(CreditGate::class);
        $required = BillableAction::BookCreation->estimatedCredits();

        $this->assertTrue($gate->allows(User::factory()->withCredits(purchasedCredits: $required)->create(), BillableAction::BookCreation));
        $this->assertFalse($gate->allows(User::factory()->withCredits(purchasedCredits: $required - 1)->create(), BillableAction::BookCreation));
    }

    public function test_admins_and_disabled_billing_bypass_the_gate(): void
    {
        $gate = app(CreditGate::class);

        $this->assertTrue($gate->allows(User::factory()->admin()->create(), BillableAction::BookCreation));

        config(['billing.enabled' => false]);

        $this->assertTrue($gate->allows(User::factory()->create(), BillableAction::BookCreation));
    }
}
