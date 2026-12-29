<?php

namespace App\Console\Commands;

use App\Models\Purchase;
use App\Models\Scopes\TenantScope;
use App\Services\Payments\PaymentStatus;
use Illuminate\Console\Command;
use Throwable;

/**
 * Asks the gateway about purchases of themes and plugins that aren't paid yet, for when its
 * webhook never arrived and the owner didn't come back to the store. Recently
 * failed ones are asked about too: the owner may have tried again and paid.
 *
 * Scheduled every ten minutes in routes/console.php.
 */
class CheckPayments extends Command
{
    /** After this long an unpaid purchase counts as failed and is no longer checked. */
    private const ABANDONED_AFTER_DAYS = 3;

    protected $signature = 'payments:check {--dry-run : List the unpaid purchases without checking them}';

    protected $description = 'Ask the payment gateway about unpaid purchases of themes and plugins';

    public function handle(): int
    {
        $abandoned = now()->subDays(self::ABANDONED_AFTER_DAYS);
        $unpaid = Purchase::withoutGlobalScope(TenantScope::class)->open()
            ->where(fn ($query) => $query->where('status', PaymentStatus::Pending)
                ->orWhere(fn ($failed) => $failed->whereNotNull('gateway_reference')->where('created_at', '>=', $abandoned)))
            ->orderBy('id')->get();

        if ($unpaid->isEmpty()) {
            $this->info('No unpaid purchases.');
            return self::SUCCESS;
        }

        $failed = false;
        foreach ($unpaid as $purchase) {
            $label = "#{$purchase->id} {$purchase->product_type->value} {$purchase->product_key} for {$purchase->tenant_slug}";

            if ($this->option('dry-run')) {
                $this->line("Unpaid: {$label}, since {$purchase->created_at}");
                continue;
            }

            // One purchase the gateway can't answer for must not hold up the others.
            try {
                $checkout = $purchase->product_type->checkout();
                $status = $checkout->confirm($purchase);
                if ($status === PaymentStatus::Pending && $purchase->created_at->lt($abandoned)) {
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
