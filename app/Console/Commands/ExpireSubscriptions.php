<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Subscription;
use Illuminate\Console\Command;

/**
 * Marks subscriptions past their end date as expired and flags their store.
 *
 * Access is already blocked the moment ends_at passes (CheckSubscriptionStatus
 * is date-based), so this keeps the stored statuses truthful for the
 * super-admin lists, billing page and reporting. Renewal stays an explicit
 * owner action (Billing > Renew): there is no real payment gateway yet, so
 * nothing is auto-charged.
 *
 * Scheduled hourly in routes/console.php; needs the server cron:
 *   * * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
 */
class ExpireSubscriptions extends Command
{
    protected $signature = 'subscriptions:expire {--dry-run : List what would expire without changing anything}';

    protected $description = 'Mark active subscriptions past their end date as expired';

    public function handle(): int
    {
        $due = Subscription::with('tenant')
            ->where('status', 'active')
            ->where('ends_at', '<', now())
            ->get();

        if ($due->isEmpty()) {
            $this->info('No subscriptions to expire.');
            return self::SUCCESS;
        }

        foreach ($due as $subscription) {
            $tenant = $subscription->tenant;
            $label = $tenant ? "{$tenant->name} ({$tenant->slug})" : "subscription #{$subscription->id}";

            if ($this->option('dry-run')) {
                $this->line("Would expire: {$label}, ended {$subscription->ends_at}");
                continue;
            }

            $subscription->update(['status' => 'expired']);

            // Don't overwrite a deliberate super-admin suspension, and leave the
            // store active if it still holds another active subscription.
            if ($tenant && $tenant->status === 'active' && ! $tenant->activeSubscription()) {
                $tenant->update(['status' => 'expired']);
            }

            ActivityLog::log('subscription.expired', "Subscription for {$label} expired (ended {$subscription->ends_at})", $subscription);
            $this->line("Expired: {$label}");
        }

        $this->info(($this->option('dry-run') ? 'Would expire ' : 'Expired ') . $due->count() . ' subscription(s).');

        return self::SUCCESS;
    }
}
