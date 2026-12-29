<?php

namespace App\Services\Theme;

use App\Models\Tenant;
use App\Models\ThemeListing;
use App\Models\ThemePurchase;
use App\Services\Sales\ProductSales;
use Illuminate\Support\Facades\DB;

/** Which themes are for sale, and which of those a store may use. A theme never listed is free. */
class ThemeSales extends ProductSales
{
    public function __construct(private ThemeRegistry $themes)
    {
    }

    /** The themes this store would have to buy first. @return array<string, ThemeListing> key => listing */
    public function locked(Tenant $tenant): array
    {
        $forSale = array_filter($this->listings(), fn (ThemeListing $listing) => $listing->is_for_sale);

        return $forSale ? array_diff_key($forSale, array_flip($this->ownedBy($tenant))) : [];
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
            $listing = ThemeListing::firstOrNew(['product_key' => $theme->key]);
            $goesOnSale = $forSale && ! $listing->is_for_sale;
            $listing->fill(['price' => $price, 'is_for_sale' => $forSale])->save();

            if ($goesOnSale) {
                $this->giveToCurrentUsers($theme, $listing);
            }
        });
    }

    public function isInUse(Tenant $tenant, string $key): bool
    {
        return $tenant->theme === $key;
    }

    protected function names(): array
    {
        return array_map(fn (Theme $theme) => $theme->name, $this->themes->all());
    }

    protected function costs(string $key): bool
    {
        return $this->listings()[$key]->is_for_sale;
    }

    protected function listingModel(): string
    {
        return ThemeListing::class;
    }

    protected function purchaseModel(): string
    {
        return ThemePurchase::class;
    }

    private function giveToCurrentUsers(Theme $theme, ThemeListing $listing): void
    {
        $owners = $this->paid()->where('product_key', $theme->key)->whereNotNull('tenant_id')->select('tenant_id');

        Tenant::where('theme', $theme->key)->whereNotIn('id', $owners)->get(['id', 'slug'])
            ->each(fn (Tenant $tenant) => $this->give($tenant, $listing));
    }
}
