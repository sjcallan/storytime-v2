<?php

namespace App\Services\Billing;

use App\Enums\BillableAction;
use App\Exceptions\Billing\InsufficientCreditsException;
use App\Models\User;

class CreditGate
{
    /**
     * Ensure the user can afford to start the given action.
     *
     * @throws InsufficientCreditsException
     */
    public function ensureCanAfford(User $user, BillableAction $action): void
    {
        if ($this->allows($user, $action)) {
            return;
        }

        throw new InsufficientCreditsException(
            $action,
            $action->estimatedCredits(),
            $user->totalCredits(),
        );
    }

    /**
     * Whether the user can afford to start the given action.
     */
    public function allows(User $user, BillableAction $action): bool
    {
        if ($user->isBillingExempt()) {
            return true;
        }

        return $user->canAffordCredits($action->estimatedCredits());
    }
}
