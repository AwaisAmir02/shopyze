<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Support\DefaultNavigation;
use Illuminate\Console\Command;

/**
 * Backfill: give stores created before the menu builder existed a header
 * menu matching what their hardcoded header showed, so their navigation
 * doesn't go blank. Safe to run repeatedly: stores that already have a
 * header menu (including ones the owner edited or emptied) are skipped.
 */
class SeedDefaultNavigation extends Command
{
    protected $signature = 'nav:seed-defaults {--tenant=* : Only these store IDs or slugs}';

    protected $description = 'Create a header menu (All Products + top-level categories) for stores that have none';

    public function handle(): int
    {
        $filter = $this->option('tenant');

        $query = Tenant::query()->orderBy('id');
        if ($filter) {
            $query->where(fn ($q) => $q->whereIn('id', array_filter($filter, 'ctype_digit'))->orWhereIn('slug', $filter));
        }

        $stores = 0;
        $menus = 0;

        $query->each(function (Tenant $tenant) use (&$stores, &$menus) {
            $created = DefaultNavigation::seed($tenant);
            $stores++;
            $menus += $created ? 1 : 0;
            $this->line(sprintf('  %-30s %s', $tenant->slug, $created ? "header menu created ({$created} items)" : 'already has a header menu'));
        });

        $this->info("Checked {$stores} store(s); created {$menus} menu(s).");

        return self::SUCCESS;
    }
}
