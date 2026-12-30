<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Requires the server cron entry: * * * * * php artisan schedule:run
// (see DEPLOYMENT.md). withoutOverlapping uses the cache lock store.
Schedule::command('subscriptions:expire')->hourly()->withoutOverlapping();
// If the server kills a run, the next ones wait half an hour for it, not a day.
Schedule::command('payments:check')->everyTenMinutes()->withoutOverlapping(30);
Schedule::command('orders:check-payments')->everyTenMinutes()->withoutOverlapping(30);
Schedule::command('checkouts:remind')->everyTenMinutes()->withoutOverlapping(30);
Schedule::command('reorders:remind')->dailyAt('06:00')->withoutOverlapping(120);
Schedule::command('reviews:ask')->dailyAt('08:00')->withoutOverlapping(120);
Schedule::command('automations:run')->dailyAt('07:00')->withoutOverlapping(120);
Schedule::command('checkouts:prune')->dailyAt('03:30');
Schedule::command('model:prune', ['--model' => [\App\Models\WebhookDelivery::class]])->dailyAt('03:40');
Schedule::command('payments:check --paid')->dailyAt('04:00'); // refunds we were not told about
