<?php

namespace App\Providers;

use App\Services\Theme\StoreTheme;
use App\Services\Theme\ThemeRegistry;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Real DNS for custom-domain verification; swap for a fake in tests.
        $this->app->bind(
            \App\Services\Domains\TxtRecordResolver::class,
            \App\Services\Domains\DnsTxtRecordResolver::class,
        );

        // The section types; stateless, so one instance is enough.
        $this->app->singleton(\App\Services\Builder\BlockRegistry::class);

        // The storefront themes; config only, so one instance is enough.
        $this->app->singleton(\App\Services\Theme\ThemeRegistry::class);

        // The plugins on offer, and which of them the current store has on.
        $this->app->singleton(\App\Plugins\PluginRegistry::class);
        $this->app->scoped(\App\Plugins\StorePlugins::class);
        $this->app->scoped(\App\Plugins\SeoTools\SearchAppearance::class);

        // The gateway that new payments go to (config/payments.php).
        $this->app->bind(\App\Services\Payments\PaymentGateway::class, fn ($app) => $app->make(\App\Services\Payments\PaymentGateways::class)->current());

        // Resolved once per request (Octane-safe), shared by every storefront view.
        $this->app->scoped(\App\Services\Storefront\NavigationMenu::class);

        // Per-request <head> SEO data, filled by storefront controllers.
        $this->app->scoped(\App\Services\Storefront\Seo::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // @money($amount): an amount in the current store's currency ("Rs 1,500.00").
        // Order amounts use $order->money() instead (the order's own currency).
        // @price($amount): the same for shoppers, in the currency they chose.
        \Illuminate\Support\Facades\Blade::directive('price', fn (string $expression) => "<?php echo e(\\App\\Support\\Currency::price({$expression})); ?>");
        \Illuminate\Support\Facades\Blade::directive('money', fn (string $expression) => "<?php echo e(\\App\\Support\\Currency::format({$expression})); ?>");

        // The store's menus: header (also the menu drawer) and footer (empty: the standard columns).
        View::composer(['layouts.storefront', 'storefront.header.menu', 'storefront.footer.main'], function ($view) {
            $menu = fn (string $location) => app()->bound('tenant') ? app(\App\Services\Storefront\NavigationMenu::class)->items($location) : [];
            $view->with('headerMenu', $menu(\App\Models\Menu::LOCATION_HEADER))->with('footerMenu', $menu(\App\Models\Menu::LOCATION_FOOTER));
        });

        // A header or footer arranged in the page builder; empty: the standard one.
        View::composer('layouts.storefront', function ($view) {
            $regions = app()->bound('tenant') ? app(\App\Services\Storefront\SectionRenderer::class)->regions() : [];
            $view->with('headerSections', $regions['header'] ?? [])->with('footerSections', $regions['footer'] ?? []);
        });

        // The store's theme, for the pages that write its colors and fonts.
        // A theme preview passes its own.
        View::composer(['layouts.storefront', 'storefront.suspended', 'storefront.partials.custom-html-frame'], function ($view) {
            if (isset($view->getData()['theme'])) {
                return;
            }
            $tenant = app('tenant');
            $view->with('theme', StoreTheme::of($tenant, app(ThemeRegistry::class)->forStore($tenant)));
        });

        // SEO Tools follows the pages it knows: what was chosen for a deleted one goes, a moved one gets a redirect.
        foreach (\Illuminate\Support\Arr::except(\App\Plugins\SeoTools\SearchAppearance::TYPES, \App\Plugins\SeoTools\SearchAppearance::HOME) as $model) {
            $model::observe(\App\Plugins\SeoTools\SubjectObserver::class);
        }

        \App\Models\Order::observe(\App\Plugins\StoreEventObserver::class);
        \App\Models\Customer::observe(\App\Plugins\StoreEventObserver::class);

        // Behind a TLS-terminating proxy the app may see plain-http requests;
        // without this, route() would emit http:// form actions on an https
        // page and the login POST loses its session (419 Page Expired).
        if (config('app.force_https')) {
            URL::forceScheme('https');
        }

        // Guest auth forms (register, forgot/reset password): 6 attempts per
        // minute per IP, counted separately for each form and each store host.
        // Plain `throttle:6,1` would key on IP only for domain-less tenant
        // routes, so every auth form across every store would share one bucket.
        RateLimiter::for('auth-forms', function (Request $request) {
            return Limit::perMinute(6)->by(implode('|', [
                $request->ip(),
                $request->getHost(),
                $request->route()?->getName(),
            ]));
        });
    }
}
