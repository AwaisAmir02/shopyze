<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Support\DefaultPages;
use Illuminate\Console\Command;

/**
 * Backfill: give stores created before CMS pages existed the default
 * About / FAQ / Returns / Privacy / Terms pages, so their existing
 * /pages/{slug} links keep working. Safe to run repeatedly: pages a store
 * already has (including ones the owner edited) are never touched.
 */
class SeedDefaultPages extends Command
{
    protected $signature = 'pages:seed-defaults {--tenant=* : Only these store IDs or slugs}';

    protected $description = 'Create the default About/FAQ/Returns/Privacy/Terms pages for stores that are missing them';

    public function handle(): int
    {
        $filter = $this->option('tenant');

        $query = Tenant::query()->orderBy('id');
        if ($filter) {
            $query->where(fn ($q) => $q->whereIn('id', array_filter($filter, 'ctype_digit'))->orWhereIn('slug', $filter));
        }

        $stores = 0;
        $pages = 0;

        $query->each(function (Tenant $tenant) use (&$stores, &$pages) {
            $created = DefaultPages::seed($tenant);
            $stores++;
            $pages += $created;
            $this->line(sprintf('  %-30s %s', $tenant->slug, $created ? "{$created} page(s) created" : 'already has them'));
        });

        $this->info("Checked {$stores} store(s); created {$pages} page(s).");

        return self::SUCCESS;
    }
}
