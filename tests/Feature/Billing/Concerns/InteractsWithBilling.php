<?php

namespace Tests\Feature\Billing\Concerns;

use App\Events\User\UserCreatedEvent;
use App\Services\Billing\PlanCatalog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;

trait InteractsWithBilling
{
    /**
     * Enable billing, skip side effects of user creation, and seed Stripe price IDs so no API calls are made.
     *
     * @param  array<int, class-string>  $alsoFakeEvents
     */
    protected function setUpBilling(array $alsoFakeEvents = []): void
    {
        config([
            'billing.enabled' => true,
            'billing.exempt_admins' => true,
            'cashier.webhook.secret' => null,
        ]);

        Event::fake([UserCreatedEvent::class, ...$alsoFakeEvents]);

        Cache::put(PlanCatalog::PRICE_CACHE_KEY, $this->fakePriceIds(), now()->addHour());
    }

    /**
     * @return array<string, string>
     */
    protected function fakePriceIds(): array
    {
        return collect(config('billing.plans'))
            ->merge(config('billing.packs'))
            ->mapWithKeys(fn (array $item) => [$item['lookup_key'] => 'price_test_'.$item['lookup_key']])
            ->all();
    }

    protected function priceIdFor(string $lookupKey): string
    {
        return 'price_test_'.$lookupKey;
    }
}
