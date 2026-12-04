<?php

namespace App\Services\Billing;

use App\Enums\CreditTransactionType;
use App\Models\CreditTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class CreditLedgerService
{
    /**
     * Reset the plan allowance to a fresh monthly grant, expiring any unused allowance.
     */
    public function grantPlanAllowance(User $user, int $credits, string $reference, string $description): ?CreditTransaction
    {
        return $this->withLockedUser($user, $reference, function (User $lockedUser) use ($credits, $reference, $description) {
            if ($lockedUser->plan_credits > 0) {
                $this->write($lockedUser, CreditTransactionType::PlanExpiry, -$lockedUser->plan_credits, 0, "{$reference}:expiry", 'Unused monthly allowance expired');
            }

            return $this->write($lockedUser, CreditTransactionType::PlanGrant, $credits, 0, $reference, $description);
        });
    }

    /**
     * Add credits to the current plan allowance (for example, after a prorated upgrade).
     */
    public function addPlanCredits(User $user, int $credits, string $reference, string $description): ?CreditTransaction
    {
        return $this->withLockedUser($user, $reference, function (User $lockedUser) use ($credits, $reference, $description) {
            return $this->write($lockedUser, CreditTransactionType::PlanGrant, $credits, 0, $reference, $description);
        });
    }

    /**
     * Expire whatever remains of the plan allowance.
     */
    public function expirePlanCredits(User $user, string $reference, string $description = 'Plan ended'): ?CreditTransaction
    {
        return $this->withLockedUser($user, $reference, function (User $lockedUser) use ($reference, $description) {
            if ($lockedUser->plan_credits <= 0) {
                return null;
            }

            return $this->write($lockedUser, CreditTransactionType::PlanExpiry, -$lockedUser->plan_credits, 0, $reference, $description);
        });
    }

    /**
     * Grant credits that never expire (trial, packs, refunds and adjustments).
     */
    public function grantPurchasedCredits(
        User $user,
        int $credits,
        CreditTransactionType $type,
        ?string $reference,
        string $description,
    ): ?CreditTransaction {
        return $this->withLockedUser($user, $reference, function (User $lockedUser) use ($credits, $type, $reference, $description) {
            return $this->write($lockedUser, $type, 0, $credits, $reference, $description);
        });
    }

    /**
     * Spend credits, drawing from the plan allowance first and purchased credits second.
     *
     * Purchased credits may go negative by the overrun of a single in-flight
     * action; the credit gate blocks new work until the balance recovers.
     */
    public function spend(
        User $user,
        int $credits,
        string $description,
        ?string $reference = null,
        ?Model $subject = null,
        ?string $profileId = null,
    ): ?CreditTransaction {
        if ($credits <= 0) {
            return null;
        }

        return $this->withLockedUser($user, $reference, function (User $lockedUser) use ($credits, $description, $reference, $subject, $profileId) {
            $fromPlan = min($credits, max(0, $lockedUser->plan_credits));
            $fromPurchased = $credits - $fromPlan;

            return $this->write(
                $lockedUser,
                CreditTransactionType::Spend,
                -$fromPlan,
                -$fromPurchased,
                $reference,
                $description,
                $subject,
                $profileId,
            );
        });
    }

    /**
     * Whether a ledger entry with the given reference already exists.
     */
    public function hasReference(string $reference): bool
    {
        return CreditTransaction::query()->where('reference', $reference)->exists();
    }

    /**
     * Run a ledger mutation against a row-locked user, skipping duplicate references.
     *
     * @param  callable(User): ?CreditTransaction  $callback
     */
    protected function withLockedUser(User $user, ?string $reference, callable $callback): ?CreditTransaction
    {
        try {
            $transaction = DB::transaction(function () use ($user, $reference, $callback) {
                if ($reference !== null) {
                    $existing = CreditTransaction::query()->where('reference', $reference)->first();

                    if ($existing !== null) {
                        return $existing;
                    }
                }

                $lockedUser = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

                return $callback($lockedUser);
            });
        } catch (UniqueConstraintViolationException) {
            $transaction = CreditTransaction::query()->where('reference', $reference)->first();
        }

        $user->refresh();

        return $transaction;
    }

    /**
     * Apply balance deltas to the locked user and append a ledger row.
     */
    protected function write(
        User $user,
        CreditTransactionType $type,
        int $planDelta,
        int $purchasedDelta,
        ?string $reference,
        string $description,
        ?Model $subject = null,
        ?string $profileId = null,
    ): CreditTransaction {
        $user->forceFill([
            'plan_credits' => max(0, $user->plan_credits + $planDelta),
            'purchased_credits' => $user->purchased_credits + $purchasedDelta,
        ])->saveQuietly();

        return CreditTransaction::query()->create([
            'user_id' => $user->id,
            'profile_id' => $profileId,
            'type' => $type,
            'plan_amount' => $planDelta,
            'purchased_amount' => $purchasedDelta,
            'plan_balance_after' => $user->plan_credits,
            'purchased_balance_after' => $user->purchased_credits,
            'reference' => $reference,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => $description,
        ]);
    }
}
