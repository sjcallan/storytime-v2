<?php

namespace App\Services\Billing;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Number;
use Laravel\Cashier\Cashier;
use RuntimeException;
use Throwable;

class PlanCatalog
{
    public const PRICE_CACHE_KEY = 'billing.stripe_price_ids';

    /**
     * All subscription plans, keyed by plan key.
     *
     * @return Collection<string, array{key: string, name: string, description: string, price: int, interval: string, monthly_credits: int, lookup_key: string, features: array<int, string>, highlighted: bool}>
     */
    public function plans(): Collection
    {
        return collect(config('billing.plans', []))
            ->map(fn (array $plan, string $key) => ['key' => $key, ...$plan]);
    }

    /**
     * All one-time credit packs, keyed by pack key.
     *
     * @return Collection<string, array{key: string, name: string, price: int, credits: int, lookup_key: string}>
     */
    public function packs(): Collection
    {
        return collect(config('billing.packs', []))
            ->map(fn (array $pack, string $key) => ['key' => $key, ...$pack]);
    }

    /**
     * @return array{key: string, name: string, description: string, price: int, interval: string, monthly_credits: int, lookup_key: string, features: array<int, string>, highlighted: bool}|null
     */
    public function plan(string $key): ?array
    {
        return $this->plans()->get($key);
    }

    /**
     * @return array{key: string, name: string, price: int, credits: int, lookup_key: string}|null
     */
    public function pack(string $key): ?array
    {
        return $this->packs()->get($key);
    }

    /**
     * Find the plan that a Stripe price belongs to.
     *
     * @return array{key: string, name: string, description: string, price: int, interval: string, monthly_credits: int, lookup_key: string, features: array<int, string>, highlighted: bool}|null
     */
    public function planForPriceId(?string $priceId): ?array
    {
        if ($priceId === null) {
            return null;
        }

        $lookupKey = array_search($priceId, $this->priceIds(), true);

        return $lookupKey === false
            ? null
            : $this->plans()->firstWhere('lookup_key', $lookupKey);
    }

    /**
     * Same as planForPriceId, but returns null instead of failing when Stripe is unreachable.
     *
     * @return array{key: string, name: string, description: string, price: int, interval: string, monthly_credits: int, lookup_key: string, features: array<int, string>, highlighted: bool}|null
     */
    public function planForPriceIdSafely(?string $priceId): ?array
    {
        try {
            return $this->planForPriceId($priceId);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    /**
     * Resolve the Stripe price ID for a catalog lookup key.
     */
    public function priceId(string $lookupKey): string
    {
        $priceId = $this->priceIds()[$lookupKey] ?? null;

        if ($priceId === null) {
            Cache::forget(self::PRICE_CACHE_KEY);
            $priceId = $this->priceIds()[$lookupKey] ?? null;
        }

        if ($priceId === null) {
            throw new RuntimeException("No active Stripe price found for [{$lookupKey}]. Run `php artisan billing:sync-stripe-catalog`.");
        }

        return $priceId;
    }

    /**
     * Map of catalog lookup keys to active Stripe price IDs.
     *
     * @return array<string, string>
     */
    public function priceIds(): array
    {
        return Cache::remember(self::PRICE_CACHE_KEY, now()->addDay(), function () {
            $lookupKeys = $this->plans()->pluck('lookup_key')
                ->merge($this->packs()->pluck('lookup_key'))
                ->values()
                ->all();

            $prices = Cashier::stripe()->prices->all([
                'lookup_keys' => $lookupKeys,
                'active' => true,
                'limit' => 100,
            ]);

            return collect($prices->data)
                ->mapWithKeys(fn ($price) => [$price->lookup_key => $price->id])
                ->all();
        });
    }

    /**
     * Pricing data shared with the homepage and billing center.
     *
     * @return array{trial_credits: int, credits_per_book: int, costs: array<string, int>, plans: array<int, array<string, mixed>>, packs: array<int, array<string, mixed>>}
     */
    public function toFrontend(): array
    {
        $creditsPerBook = max(1, (int) config('billing.credits_per_book'));

        return [
            'trial_credits' => (int) config('billing.trial_credits'),
            'credits_per_book' => $creditsPerBook,
            'costs' => config('billing.costs'),
            'plans' => $this->plans()->map(fn (array $plan) => [
                'key' => $plan['key'],
                'name' => $plan['name'],
                'description' => $plan['description'],
                'price' => $plan['price'],
                'price_formatted' => $this->formatCents($plan['price']),
                'interval' => $plan['interval'],
                'monthly_credits' => $plan['monthly_credits'],
                'books_estimate' => intdiv($plan['monthly_credits'], $creditsPerBook),
                'features' => $plan['features'],
                'highlighted' => $plan['highlighted'],
            ])->values()->all(),
            'packs' => $this->packs()->map(fn (array $pack) => [
                'key' => $pack['key'],
                'name' => $pack['name'],
                'price' => $pack['price'],
                'price_formatted' => $this->formatCents($pack['price']),
                'credits' => $pack['credits'],
                'books_estimate' => intdiv($pack['credits'], $creditsPerBook),
            ])->values()->all(),
        ];
    }

    /**
     * The lowest price paid for a single credit across plans and packs, in dollars.
     */
    public function lowestCreditValue(): float
    {
        $rates = $this->plans()->map(fn (array $plan) => $plan['price'] / max(1, $plan['monthly_credits']))
            ->merge($this->packs()->map(fn (array $pack) => $pack['price'] / max(1, $pack['credits'])));

        return $rates->isEmpty() ? 0.0 : round($rates->min() / 100, 5);
    }

    public function formatCents(int $cents): string
    {
        return Number::currency($cents / 100, strtoupper(config('cashier.currency', 'usd')));
    }
}
