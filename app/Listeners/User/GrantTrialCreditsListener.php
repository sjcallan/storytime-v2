<?php

namespace App\Listeners\User;

use App\Services\Billing\TrialCreditService;

class GrantTrialCreditsListener
{
    public function __construct(protected TrialCreditService $trialCredits) {}

    /**
     * Give every new account its free trial credits.
     */
    public function handle(object $event): void
    {
        $this->trialCredits->grant($event->user);
    }
}
