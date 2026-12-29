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

    protected function paid(Purchase $purchase): void
    {
        ActivityLog::log('theme.purchased', "{$purchase->tenant_slug} bought the {$this->name($purchase)} theme for {$purchase->formattedPrice()}", $purchase, null, $purchase->tenant_id);
    }

    /** A store using the theme goes back to the default one, unless it may still use it. */
    protected function refunded(Purchase $purchase): void
    {
        $name = $this->name($purchase);
        ActivityLog::log('theme.refunded', "Refunded {$purchase->formattedPrice()} for the {$name} theme to {$purchase->tenant_slug}", $purchase, null, $purchase->tenant_id);

        $store = Tenant::find($purchase->tenant_id);
        if ($store && $store->theme === $purchase->product_key && isset($this->sales->locked($store)[$purchase->product_key])) {
            $this->switcher->switch($store, $this->themes->default());
            ActivityLog::log('theme.updated', "Changed the store theme to {$this->themes->default()->name}: {$name} was refunded", $store, null, $store->id);
        }
    }

    private function name(Purchase $purchase): string
    {
        return $this->themes->find($purchase->product_key)?->name ?? $purchase->product_key;
    }
}
