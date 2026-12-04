<?php

namespace App\Console\Commands\Billing;

use App\Services\Billing\StripeCatalogSync;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SyncStripeCatalog extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'billing:sync-stripe-catalog';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create or update Storytime plans, credit packs and the customer portal in Stripe';

    /**
     * Execute the console command.
     */
    public function handle(StripeCatalogSync $catalogSync): int
    {
        $mode = str_starts_with((string) config('cashier.secret'), 'sk_live') ? 'LIVE' : 'test';
        $this->components->info("Syncing the billing catalog to Stripe ({$mode} mode)...");

        $results = $catalogSync->sync();

        $this->table(
            ['Type', 'Key', 'Product', 'Price', 'Status'],
            collect($results)->map(fn (array $row) => array_values($row))->all(),
        );

        Cache::forget(StripeCatalogSync::PORTAL_CACHE_KEY);
        $portalConfiguration = $catalogSync->portalConfigurationId(route('billing.show'));

        $this->components->info("Customer portal configuration: {$portalConfiguration}");

        return self::SUCCESS;
    }
}
