<?php

namespace App\Console\Commands;

use App\Http\Controllers\Storefront\CatalogController;
use App\Http\Controllers\Storefront\PageController;
use App\Models\ClientUser;
use App\Models\Page;
use App\Models\Tenant;
use App\Support\TenantUrl;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

/**
 * Safety net for changes to section rendering. Renders every store's homepage
 * and CMS pages (drafts too) and saves the HTML, or compares it with an
 * earlier run:
 *
 *   php artisan storefront:html-snapshot storage/app/before
 *   ... change code ...
 *   php artisan storefront:html-snapshot storage/app/before --compare
 *
 * Only reads the database. Values that differ on every render (CSRF tokens,
 * uniqid() element ids, built asset names) are masked first.
 */
class SnapshotStorefrontHtml extends Command
{
    protected $signature = 'storefront:html-snapshot
        {path : Directory the snapshot is saved in}
        {--compare : Compare with the saved snapshot instead of saving one}
        {--tenant=* : Only these store IDs or slugs}';

    protected $description = 'Save or compare the rendered HTML of every store\'s homepage and pages';

    public function handle(): int
    {
        // Rendering must not write session rows.
        config(['session.driver' => 'array']);

        $dir = $this->argument('path');
        $compare = (bool) $this->option('compare');
        if ($compare && ! File::isDirectory($dir)) {
            $this->error("No snapshot in {$dir}.");

            return self::FAILURE;
        }
        File::ensureDirectoryExists($dir);

        $filter = $this->option('tenant');
        $tenants = Tenant::query()->orderBy('id')
            ->when($filter, fn ($q) => $q->where(fn ($q) => $q->whereIn('id', array_filter($filter, 'ctype_digit'))->orWhereIn('slug', $filter)))
            ->get();

        $rendered = 0;
        $different = [];

        foreach ($tenants as $tenant) {
            foreach ($this->renderStore($tenant) as $name => $html) {
                $file = "{$dir}/{$tenant->id}-{$name}.html";
                $rendered++;

                if (! $compare) {
                    File::put($file, $html);
                } elseif (! File::exists($file) || File::get($file) !== $html) {
                    $different[] = basename($file);
                    File::put("{$file}.new", $html);
                }
            }
        }

        if (! $compare) {
            $this->info("Saved {$rendered} page(s) of {$tenants->count()} store(s) to {$dir}.");

            return self::SUCCESS;
        }

        foreach ($different as $name) {
            $this->error("Different: {$name} (new version saved next to it as .new)");
        }
        $this->info("Compared {$rendered} page(s) of {$tenants->count()} store(s): " . count($different) . ' different.');

        return $different ? self::FAILURE : self::SUCCESS;
    }

    /** @return iterable<string, string> file name => masked HTML */
    private function renderStore(Tenant $tenant): iterable
    {
        app()->instance('tenant', $tenant);
        app()->instance(Tenant::class, $tenant);

        // Draft pages render as the preview a signed-in store user gets.
        auth('client')->setUser((new ClientUser())->forceFill(['id' => 0, 'tenant_id' => $tenant->id]));

        yield 'home' => $this->render($tenant, '/', fn (Request $request) => app(CatalogController::class)->index($request));

        foreach (Page::orderBy('id')->get() as $page) {
            yield 'page-' . $page->slug => $this->render($tenant, '/pages/' . $page->slug,
                fn () => app()->call([app(PageController::class), 'show'], ['page' => $page->slug]));
        }

        app()->forgetInstance('tenant');
        app()->forgetInstance(Tenant::class);
        auth('client')->forgetUser();
    }

    private function render(Tenant $tenant, string $path, callable $action): string
    {
        // A fresh request each time: SEO tags and menus are kept per request.
        app()->forgetScopedInstances();
        $request = Request::create(TenantUrl::forTenant($tenant, $path));
        $request->setLaravelSession(app('session.store'));
        app()->instance('request', $request);

        return $this->mask($action($request)->render());
    }

    private function mask(string $html): string
    {
        return preg_replace(
            ['/(name="(?:_token|csrf-token)"[^>]*(?:value|content)=")[^"]*/', '/\b(tabgroup|testimonials|seo-body)-[0-9a-f]{13}\b/', '#(/build/assets/[\w.]+)-[\w-]{8}\.(css|js)#', '/\s+/'],
            ['$1', '$1-ID', '$1.$2', ' '],
            $html,
        );
    }
}
