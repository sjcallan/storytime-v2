<?php

namespace App\Enums;

enum CreditTransactionType: string
{
    case TrialGrant = 'trial_grant';
    case PlanGrant = 'plan_grant';
    case PlanExpiry = 'plan_expiry';
    case PackPurchase = 'pack_purchase';
    case Spend = 'spend';
    case Refund = 'refund';
    case AdminAdjustment = 'admin_adjustment';

    /**
     * Get a human-readable label for this transaction type.
     */
    public function label(): string
    {
        return match ($this) {
            self::TrialGrant => 'Free trial',
            self::PlanGrant => 'Monthly allowance',
            self::PlanExpiry => 'Allowance expired',
            self::PackPurchase => 'Credit pack',
            self::Spend => 'Used',
            self::Refund => 'Refund',
            self::AdminAdjustment => 'Adjustment',
        };
    }
}
