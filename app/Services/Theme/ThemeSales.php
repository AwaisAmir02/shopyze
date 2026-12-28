<?php

namespace App\Services\Theme;

use App\Models\Tenant;
use App\Models\ThemeListing;
use App\Models\ThemePurchase;
use App\Services\Payments\PaymentStatus;
use Illuminate\Support\Facades\DB;

/** Which themes are for sale, and which of those a store may use. */
class ThemeSales
{
    public function __construct(private ThemeRegistry $themes)
    {
    }

    /** Every theme's listing; one never listed is free. @return array<string, ThemeListing> key => listing */
    public function listings(): array
    {
        $saved = ThemeListing::all()->keyBy('theme_key');

        return array_map(fn (Theme $theme) => $saved[$theme->key] ?? new ThemeListing(['theme_key' => $theme->key]), $this->themes->all());
    }

    /** The themes this store would have to buy first. @return array<string, ThemeListing> key => listing */
    public function locked(Tenant $tenant): array
    {
        $forSale = array_filter($this->listings(), fn (ThemeListing $listing) => $listing->is_for_sale);

        return $forSale ? array_diff_key($forSale, array_flip($this->owners()->where('tenant_id', $tenant->id)->pluck('theme_key')->all())) : [];
    }

    /** The default theme stays free: every new store starts on it, and any store can fall back to it. */
    public function canSell(Theme $theme): bool
    {
        return $theme->key !== config('themes.default');
    }

    /** Stores using a theme when it goes on sale own it from then on, for free. */
    public function list(Theme $theme, string $price, bool $forSale): void
    {
        DB::transaction(function () use ($theme, $price, $forSale) {
            $listing = ThemeListing::firstOrNew(['theme_key' => $theme->key]);
            $goesOnSale = $forSale && ! $listing->is_for_sale;
            $listing->fill(['price' => $price, 'is_for_sale' => $forSale])->save();

            if ($goesOnSale) {
                $this->giveToCurrentUsers($theme, $listing);
            }
        });
    }

    private function giveToCurrentUsers(Theme $theme, ThemeListing $listing): void
    {
        $owners = $this->owners()->where('theme_key', $theme->key)->whereNotNull('tenant_id')->select('tenant_id');

        Tenant::where('theme', $theme->key)->whereNotIn('id', $owners)->get(['id', 'slug'])
            ->each(fn (Tenant $tenant) => ThemePurchase::create([
                'tenant_id' => $tenant->id,
                'tenant_slug' => $tenant->slug,
                'theme_key' => $theme->key,
                'price_paid' => 0,
                'currency' => $listing->currency,
                'status' => PaymentStatus::Paid,
                'gateway' => ThemePurchase::GATEWAY_EXISTING,
            ]));
    }

    private function owners()
    {
        return ThemePurchase::withoutGlobalScopes()->where('status', PaymentStatus::Paid);
    }
}
