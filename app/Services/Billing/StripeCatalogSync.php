<?php

namespace App\Services\Billing;

use Illuminate\Support\Facades\Cache;
use Laravel\Cashier\Cashier;
use Stripe\Exception\InvalidRequestException;
use Stripe\Price;
use Stripe\StripeClient;

class StripeCatalogSync
{
    public const PORTAL_CACHE_KEY = 'billing.stripe_portal_configuration';

    public function __construct(protected PlanCatalog $catalog) {}

    /**
     * Create or update every product and price in the catalog. Safe to run repeatedly.
     *
     * @return array<int, array{type: string, key: string, product: string, price: string, status: string}>
     */
    public function sync(): array
    {
        $results = [];

        foreach ($this->catalog->plans() as $plan) {
            $productId = 'storytime_plan_'.$plan['key'];
            $this->upsertProduct($productId, 'Storytime '.$plan['name'], $plan['description'], ['kind' => 'plan', 'plan' => $plan['key']]);

            [$price, $status] = $this->upsertPrice($productId, $plan['lookup_key'], $plan['price'], $plan['interval'], [
                'kind' => 'plan',
                'plan' => $plan['key'],
                'monthly_credits' => (string) $plan['monthly_credits'],
            ]);

            $results[] = ['type' => 'plan', 'key' => $plan['key'], 'product' => $productId, 'price' => $price->id, 'status' => $status];
        }

        foreach ($this->catalog->packs() as $pack) {
            $productId = 'storytime_pack_'.$pack['key'];
            $this->upsertProduct($productId, 'Storytime '.$pack['name'], number_format($pack['credits']).' story credits that never expire.', ['kind' => 'pack', 'pack' => $pack['key']]);

            [$price, $status] = $this->upsertPrice($productId, $pack['lookup_key'], $pack['price'], null, [
                'kind' => 'pack',
                'pack' => $pack['key'],
                'credits' => (string) $pack['credits'],
            ]);

            $results[] = ['type' => 'pack', 'key' => $pack['key'], 'product' => $productId, 'price' => $price->id, 'status' => $status];
        }

        Cache::forget(PlanCatalog::PRICE_CACHE_KEY);

        return $results;
    }

    /**
     * Find or create the customer portal configuration used for payment methods and invoice history.
     */
    public function portalConfigurationId(?string $returnUrl = null): string
    {
        return Cache::rememberForever(self::PORTAL_CACHE_KEY, function () use ($returnUrl) {
            $existing = collect($this->stripe()->billingPortal->configurations->all(['active' => true, 'limit' => 100])->data)
                ->first(fn ($configuration) => ($configuration->metadata['app'] ?? null) === 'storytime');

            if ($existing !== null) {
                return $existing->id;
            }

            return $this->stripe()->billingPortal->configurations->create([
                'business_profile' => [
                    'headline' => config('app.name').' billing',
                ],
                'default_return_url' => $returnUrl ?? route('billing.show'),
                'features' => [
                    'customer_update' => ['enabled' => true, 'allowed_updates' => ['email', 'address', 'name']],
                    'invoice_history' => ['enabled' => true],
                    'payment_method_update' => ['enabled' => true],
                    'subscription_cancel' => ['enabled' => false],
                ],
                'metadata' => ['app' => 'storytime'],
            ])->id;
        });
    }

    /**
     * @param  array<string, string>  $metadata
     */
    protected function upsertProduct(string $productId, string $name, string $description, array $metadata): void
    {
        try {
            $product = $this->stripe()->products->retrieve($productId);

            if ($product->name !== $name || $product->description !== $description || ! $product->active) {
                $this->stripe()->products->update($productId, [
                    'name' => $name,
                    'description' => $description,
                    'active' => true,
                    'metadata' => $metadata,
                ]);
            }
        } catch (InvalidRequestException $exception) {
            if ($exception->getStripeCode() !== 'resource_missing') {
                throw $exception;
            }

            $this->stripe()->products->create([
                'id' => $productId,
                'name' => $name,
                'description' => $description,
                'metadata' => $metadata,
            ]);
        }
    }

    /**
     * Keep the active price for a lookup key in step with the catalog, replacing it when the amount or interval changes.
     *
     * @param  array<string, string>  $metadata
     * @return array{0: Price, 1: string}
     */
    protected function upsertPrice(string $productId, string $lookupKey, int $amount, ?string $interval, array $metadata): array
    {
        $currency = strtolower(config('cashier.currency', 'usd'));

        $current = $this->stripe()->prices->all(['lookup_keys' => [$lookupKey], 'active' => true, 'limit' => 1])->data[0] ?? null;

        if ($current !== null
            && $current->unit_amount === $amount
            && $current->currency === $currency
            && $current->product === $productId
            && ($current->recurring?->interval ?? null) === $interval) {
            return [$current, 'unchanged'];
        }

        $price = $this->stripe()->prices->create(array_filter([
            'product' => $productId,
            'unit_amount' => $amount,
            'currency' => $currency,
            'recurring' => $interval ? ['interval' => $interval] : null,
            'lookup_key' => $lookupKey,
            'transfer_lookup_key' => true,
            'metadata' => $metadata,
        ]));

        if ($current !== null) {
            $this->stripe()->prices->update($current->id, ['active' => false]);

            return [$price, 'replaced'];
        }

        return [$price, 'created'];
    }

    protected function stripe(): StripeClient
    {
        return Cashier::stripe();
    }
}
