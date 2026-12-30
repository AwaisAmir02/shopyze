<?php

namespace App\Console\Commands;

use App\Models\ClientUser;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\Theme\ThemeRegistry;
use App\Support\TenantUrl;
use Illuminate\Console\Command;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use RuntimeException;

/**
 * Safety net for changes to how stores look. Renders the pages a shopper can
 * open in every store (drafts too) and saves the HTML, or compares it with an
 * earlier run:
 *
 *   php artisan storefront:html-snapshot storage/app/before
 *   ... change code ...
 *   php artisan storefront:html-snapshot storage/app/before --compare
 *
 * This compares HTML only. For what the CSS makes of it, run
 * tests/Browser/storefront-look.mjs on the same directory.
 *
 * Changes nothing in the database. Values that differ on every render (CSRF
 * tokens, uniqid() element ids, built asset names) are masked first.
 */
class SnapshotStorefrontHtml extends Command
{
    protected $signature = 'storefront:html-snapshot
        {path : Directory the snapshot is saved in}
        {--compare : Compare with the saved snapshot instead of saving one}
        {--tenant=* : Only these store IDs or slugs}
        {--theme= : Render every store in this theme, with its default colors}';

    protected $description = 'Save or compare the rendered HTML of every store\'s customer-facing pages';

    public function handle(): int
    {
        // Rendering must not write session rows, or anything else.
        config(['session.driver' => 'array']);
        DB::beginTransaction();

        try {
            return $this->snapshot();
        } finally {
            DB::rollBack();
        }
    }

    private function snapshot(): int
    {
        // Normally shared by the session middleware, which is skipped here.
        View::share('errors', new ViewErrorBag());

        $dir = $this->argument('path');
        $compare = (bool) $this->option('compare');
        if ($compare && ! File::isDirectory($dir)) {
            $this->error("No snapshot in {$dir}.");

            return self::FAILURE;
        }
        File::ensureDirectoryExists($dir);
        File::delete(File::glob("{$dir}/*.html.new"));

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
        if ($theme = $this->option('theme')) {
            $theme = app(ThemeRegistry::class)->find($theme) ?? throw new RuntimeException("There is no theme \"{$theme}\".");
            $tenant->forceFill(['theme' => $theme->key] + $theme->colors);
        }

        app()->instance('tenant', $tenant);
        app()->instance(Tenant::class, $tenant);

        // Draft pages render as the preview a signed-in store user gets.
        auth('client')->setUser((new ClientUser())->forceFill(['id' => 0, 'tenant_id' => $tenant->id]));

        yield 'home' => $this->render($tenant, '/');

        foreach (Page::orderBy('id')->pluck('slug') as $slug) {
            yield "page-{$slug}" => $this->render($tenant, "/pages/{$slug}");
        }

        yield from $this->renderCatalog($tenant);
        yield from $this->renderCart($tenant);
        yield from $this->renderAccount($tenant);

        yield 'blog' => $this->render($tenant, '/blog');
        if ($post = Post::orderBy('id')->value('slug')) {
            yield 'blog-post' => $this->render($tenant, "/blog/{$post}");
        }
        yield 'suspended' => $this->mask(view('storefront.suspended', ['tenant' => $tenant, 'error' => 'Unavailable.'])->render());

        app()->forgetInstance('tenant');
        app()->forgetInstance(Tenant::class);
        auth('client')->forgetUser();
    }

    /** @return iterable<string, string> */
    private function renderCatalog(Tenant $tenant): iterable
    {
        yield 'search' => $this->render($tenant, '/?search=a');
        yield 'search-empty' => $this->render($tenant, '/?search=no-such-product');

        if ($category = Product::where('status', 'active')->with('category')->orderBy('id')->first()?->category) {
            yield 'category' => $this->render($tenant, "/category/{$category->slug}");
        }

        // One product of each kind the product page treats differently.
        $products = fn () => Product::where('status', 'active')->orderBy('id');
        foreach ([
            'product' => $products()->doesntHave('variants')->whereRelation('stock', 'qty', '>', 0),
            'product-variants' => $products()->has('variants'),
            'product-sold-out' => $products()->doesntHave('variants')->whereDoesntHave('stock', fn ($q) => $q->where('qty', '>', 0)),
        ] as $name => $query) {
            if ($slug = $query->value('slug')) {
                yield $name => $this->render($tenant, "/product/{$slug}");
            }
        }
    }

    /** @return iterable<string, string> */
    private function renderCart(Tenant $tenant): iterable
    {
        yield 'cart-empty' => $this->render($tenant, '/cart');

        $products = Product::where('status', 'active')->doesntHave('variants')->whereRelation('stock', 'qty', '>', 0)->orderBy('id')->take(2)->pluck('id');
        if ($products->isNotEmpty()) {
            foreach ($products as $id) {
                $this->visit($tenant, '/cart/add', 'POST', ['product_id' => $id, 'qty' => 1]);
            }
            yield 'cart' => $this->render($tenant, '/cart');
            yield 'checkout' => $this->render($tenant, '/checkout');
            app('session.store')->flush();
        }

        if ($order = Order::orderBy('id')->value('order_number')) {
            yield 'confirmation' => $this->render($tenant, "/checkout/confirmation/{$order}");
        }
    }

    /** @return iterable<string, string> */
    private function renderAccount(Tenant $tenant): iterable
    {
        foreach (['login', 'register', 'forgot-password', 'reset-password/token'] as $path) {
            yield strtok($path, '/') => $this->render($tenant, "/{$path}");
        }

        // The customer with the most orders, or one who has done nothing yet.
        auth('customer')->setUser(
            Customer::withCount('orders')->orderByDesc('orders_count')->orderBy('id')->first()
                ?? (new Customer())->forceFill(['id' => 0, 'tenant_id' => $tenant->id, 'name' => 'Customer', 'email' => 'customer@example.com'])
        );
        yield 'account' => $this->render($tenant, '/account');
        yield 'wishlist' => $this->render($tenant, '/wishlist');
        auth('customer')->forgetUser();
    }

    private function render(Tenant $tenant, string $path): string
    {
        $response = $this->visit($tenant, $path);
        if (! $response instanceof ViewContract) {
            throw new RuntimeException("{$tenant->slug}{$path} did not render a page.");
        }

        return $this->mask($response->render());
    }

    /** Runs a storefront route without its middleware (an expired store still renders). */
    private function visit(Tenant $tenant, string $path, string $method = 'GET', array $data = []): mixed
    {
        // A fresh request each time: SEO tags and menus are kept per request.
        app()->forgetScopedInstances();
        $request = Request::create(TenantUrl::forTenant($tenant, $path), $method, $data);
        if ($method !== 'GET') {
            $request->headers->set('Accept', 'application/json');
        }
        $request->setLaravelSession(app('session.store'));
        app()->instance('request', $request);

        $route = Route::getRoutes()->match($request);
        // A route keeps its controller, and with it the previous page's SEO data.
        $route->flushController();
        $request->setRouteResolver(fn () => $route);

        return $route->run();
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
