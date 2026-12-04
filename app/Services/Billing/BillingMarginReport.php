<?php

namespace App\Services\Billing;

use App\Enums\CreditTransactionType;
use App\Models\CreditTransaction;
use Carbon\CarbonInterface;

class BillingMarginReport
{
    public function __construct(protected PlanCatalog $catalog) {}

    /**
     * Compare credits spent in a period with the provider cost recorded in request logs.
     *
     * Revenue is valued conservatively at the cheapest per-credit price offered.
     *
     * @return array{credits_spent: int, credit_value: float, estimated_revenue: float, provider_cost: float, estimated_margin: float, margin_percent: float|null, cost_per_credit: float|null}
     */
    public function forPeriod(CarbonInterface $start, CarbonInterface $end, float $providerCost): array
    {
        $spent = CreditTransaction::query()
            ->where('type', CreditTransactionType::Spend)
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('COALESCE(SUM(plan_amount + purchased_amount), 0) as credits')
            ->value('credits');

        $creditsSpent = abs((int) $spent);
        $creditValue = $this->catalog->lowestCreditValue();
        $estimatedRevenue = round($creditsSpent * $creditValue, 4);
        $estimatedMargin = round($estimatedRevenue - $providerCost, 4);

        return [
            'credits_spent' => $creditsSpent,
            'credit_value' => $creditValue,
            'estimated_revenue' => $estimatedRevenue,
            'provider_cost' => round($providerCost, 4),
            'estimated_margin' => $estimatedMargin,
            'margin_percent' => $estimatedRevenue > 0 ? round($estimatedMargin / $estimatedRevenue * 100, 1) : null,
            'cost_per_credit' => $creditsSpent > 0 ? round($providerCost / $creditsSpent, 5) : null,
        ];
    }
}
