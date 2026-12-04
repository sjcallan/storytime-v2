<?php

namespace App\Services\Billing;

use App\Enums\CreditTransactionType;
use App\Models\CreditTransaction;
use App\Models\User;

class TrialCreditService
{
    public function __construct(protected CreditLedgerService $ledger) {}

    /**
     * Grant the one-time free trial credits. Calling this again for the same user does nothing.
     */
    public function grant(User $user): ?CreditTransaction
    {
        $credits = (int) config('billing.trial_credits');

        if ($credits <= 0 || $user->trial_credits_granted_at !== null) {
            return null;
        }

        $transaction = $this->ledger->grantPurchasedCredits(
            $user,
            $credits,
            CreditTransactionType::TrialGrant,
            'trial:'.$user->id,
            'Welcome to Storytime · free trial credits',
        );

        $user->forceFill(['trial_credits_granted_at' => $transaction?->created_at ?? now()])->saveQuietly();

        return $transaction;
    }
}
