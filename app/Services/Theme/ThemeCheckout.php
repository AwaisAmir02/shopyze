<?php

namespace App\Services\Theme;

use App\Models\ActivityLog;
use App\Models\Purchase;
use App\Models\Tenant;
use App\Models\ThemeListing;
use App\Models\ThemePurchase;
use App\Services\Payments\PaymentGateways;
use App\Services\Sales\ProductCheckout;

/** Buying a theme. A paid theme is unlocked; the store changes only when its owner chooses the theme. */
class ThemeCheckout extends ProductCheckout
{
    public function __construct(
        PaymentGateways $gateways,
        private ThemeRegistry $themes,
        private ThemeSales $sales,
        private ThemeSwitcher $switcher,
    ) {
        parent::__construct($gateways);
    }

    /**
     * Start a purchase at the listed price.
     *
     * @param callable(ThemePurchase): string $returnUrl where the owner comes back to
     * @return string the gateway's page to send the owner to
     */
    public function start(Tenant $tenant, Theme $theme, ThemeListing $listing, callable $returnUrl): string
    {
        return $this->begin($tenant, $listing, "{$theme->name} theme", $returnUrl);
    }

    protected function purchases(): string
    {
        return ThemePurchase::class;
    }

    /** A store using the theme goes back to the default one. */
    protected function lost(Tenant $store, Purchase $purchase, string $because): void
    {
        if ($store->theme === $purchase->product_key && isset($this->sales->locked($store)[$purchase->product_key])) {
            $this->switcher->switch($store, $this->themes->default());
            $name = $this->sales->name($purchase->product_key);
            ActivityLog::log('theme.updated', "Changed the store theme to {$this->themes->default()->name}: {$name} {$because}", $store, null, $store->id);
        }
    }
}
