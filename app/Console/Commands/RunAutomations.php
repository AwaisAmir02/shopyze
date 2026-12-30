<?php

namespace App\Console\Commands;

use App\Mail\Marketing\CampaignEmail;
use App\Models\Automation;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Scopes\TenantScope;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Sends the emails of the stores' automations whose day has come. Once a day (routes/console.php). */
class RunAutomations extends Command
{
    protected $signature = 'automations:run';

    protected $description = 'Send the emails of the automations that stores have turned on';

    public function handle(): int
    {
        $failed = false;
        foreach (Automation::withoutGlobalScope(TenantScope::class)->with('tenant')->whereNotNull('on_since')->lazyById(100) as $automation) {
            if (! $automation->tenant?->isOperational()) {
                continue;
            }
            app()->instance('tenant', $automation->tenant);
            try {
                $automation->due()->lazyById(200)->each(fn (Order|Customer $record) => $this->send($automation, $record));
            } catch (Throwable $e) {
                report($e);
                $this->error("Automation {$automation->id}: {$e->getMessage()}");
                $failed = true;
            } finally {
                app()->forgetInstance('tenant');
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function send(Automation $automation, Order|Customer $record): void
    {
        // Together: neither an email that isn't written down nor one that was only written down.
        DB::transaction(function () use ($automation, $record) {
            if ($automation->markSent($record)) {
                $order = $record instanceof Order ? $record : null;
                $customer = $order ? $order->customer : $record;
                Mail::to($customer->email)->send(new CampaignEmail($automation, $automation->tenant, $customer, $order));
            }
        });
    }
}
