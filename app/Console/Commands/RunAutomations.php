<?php

namespace App\Console\Commands;

use App\Models\Automation;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Scopes\TenantScope;
use App\Services\Marketing\Automations;
use Illuminate\Console\Command;
use Throwable;

/** Does what the stores' automations with waiting days say, for those whose day has come. Once a day (routes/console.php). */
class RunAutomations extends Command
{
    protected $signature = 'automations:run';

    protected $description = 'Run the automations of the stores whose day has come';

    public function handle(Automations $automations): int
    {
        $failed = false;
        foreach (Automation::withoutGlobalScope(TenantScope::class)->with('tenant')->whereNotNull('on_since')->where('days', '>', 0)->lazyById(100) as $automation) {
            if (! $automation->tenant?->isOperational()) {
                continue;
            }
            app()->instance('tenant', $automation->tenant);
            try {
                $automation->due()->lazyById(200)->each(fn (Order|Customer $record) => $automations->run($automation, $record));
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
}
