<?php

namespace App\Console\Commands;

use App\Models\ThemePurchase;
use App\Services\Payments\PaymentStatus;
use App\Services\Theme\ThemeCheckout;
use Illuminate\Console\Command;
use Throwable;

/**
 * Asks the gateway about theme purchases that are still pending, for when its
 * webhook never arrived and the owner didn't come back to the store.
 *
 * Scheduled every ten minutes in routes/console.php.
 */
class CheckThemePayments extends Command
{
    /** After this long a purchase nobody paid counts as failed and is no longer checked. */
    private const ABANDONED_AFTER_DAYS = 3;

    protected $signature = 'themes:check-payments {--dry-run : List the pending purchases without checking them}';

    protected $description = 'Ask the payment gateway about pending theme purchases';

    public function handle(ThemeCheckout $checkout): int
    {
        $pending = ThemePurchase::withoutGlobalScopes()->where('status', PaymentStatus::Pending)->orderBy('id')->get();

        if ($pending->isEmpty()) {
            $this->info('No pending theme purchases.');
            return self::SUCCESS;
        }

        $failed = false;
        foreach ($pending as $purchase) {
            $label = "#{$purchase->id} {$purchase->theme_key} for {$purchase->tenant_slug}";

            if ($this->option('dry-run')) {
                $this->line("Pending: {$label}, since {$purchase->created_at}");
                continue;
            }

            // One purchase the gateway can't answer for must not hold up the others.
            try {
                $status = $checkout->confirm($purchase);
                if ($status === PaymentStatus::Pending && $purchase->created_at->lt(now()->subDays(self::ABANDONED_AFTER_DAYS))) {
                    $checkout->abandon($purchase);
                    $status = $purchase->status;
                }
                $this->line("{$label}: {$status->value}");
            } catch (Throwable $e) {
                report($e);
                $this->error("{$label}: {$e->getMessage()}");
                $failed = true;
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
