<?php

namespace App\Console\Commands\Billing;

use App\Models\User;
use App\Services\Billing\TrialCreditService;
use Illuminate\Console\Command;

class GrantTrialCredits extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'billing:grant-trial-credits {--dry-run : List the users who would receive trial credits without granting them}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Grant the one-time free trial credits to existing users who have not received them';

    /**
     * Execute the console command.
     */
    public function handle(TrialCreditService $trialCredits): int
    {
        $query = User::query()->whereNull('trial_credits_granted_at');
        $count = $query->count();

        if ($this->option('dry-run')) {
            $this->components->info("{$count} users would receive ".config('billing.trial_credits').' trial credits.');

            return self::SUCCESS;
        }

        $granted = 0;

        $query->lazyById()->each(function (User $user) use ($trialCredits, &$granted) {
            if ($trialCredits->grant($user) !== null) {
                $granted++;
            }
        });

        $this->components->info("Granted trial credits to {$granted} of {$count} users.");

        return self::SUCCESS;
    }
}
