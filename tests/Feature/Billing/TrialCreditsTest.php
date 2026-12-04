<?php

namespace Tests\Feature\Billing;

use App\Enums\CreditTransactionType;
use App\Events\User\UserCreatedEvent;
use App\Listeners\User\GrantTrialCreditsListener;
use App\Models\User;
use App\Services\Billing\TrialCreditService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Tests\Feature\Billing\Concerns\InteractsWithBilling;
use Tests\TestCase;

class TrialCreditsTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithBilling;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpBilling();
    }

    public function test_new_users_receive_trial_credits_through_the_user_created_event(): void
    {
        Event::assertListening(UserCreatedEvent::class, GrantTrialCreditsListener::class);

        $user = User::factory()->create();

        app(GrantTrialCreditsListener::class)->handle(new UserCreatedEvent($user));

        $user->refresh();
        $this->assertSame(config('billing.trial_credits'), $user->purchased_credits);
        $this->assertNotNull($user->trial_credits_granted_at);
        $this->assertDatabaseHas('credit_transactions', [
            'user_id' => $user->id,
            'type' => CreditTransactionType::TrialGrant->value,
            'reference' => 'trial:'.$user->id,
        ]);
    }

    public function test_trial_credits_are_only_granted_once(): void
    {
        $user = User::factory()->create();
        $trialCredits = app(TrialCreditService::class);

        $trialCredits->grant($user);
        $trialCredits->grant($user->fresh());

        $this->assertSame(config('billing.trial_credits'), $user->fresh()->purchased_credits);
        $this->assertSame(1, $user->creditTransactions()->count());
    }

    public function test_trial_covers_roughly_one_storybook(): void
    {
        $this->assertGreaterThanOrEqual(config('billing.credits_per_book'), config('billing.trial_credits'));
    }
}
