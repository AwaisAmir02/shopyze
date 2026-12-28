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

    /** Give a store a theme that is for sale. @return ThemePurchase|null null when it can use the theme already */
    public function grant(Tenant $tenant, Theme $theme): ?ThemePurchase
    {
        return DB::transaction(function () use ($tenant, $theme) {
            Tenant::lockForUpdate()->findOrFail($tenant->id); // two clicks, one grant
            $listing = $this->locked($tenant)[$theme->key] ?? null;

            return $listing ? $this->give($tenant, $listing) : null;
        });
    }

    /**
     * What every theme sold. Refunded and free ones are counted apart.
     *
     * @return array<string, array{sales: int, revenue: array<string, float>, refunded: int, free: int}> by theme key; revenue by currency
     */
    public function totals(): array
    {
        $totals = array_fill_keys(array_keys($this->themes->all()), ['sales' => 0, 'revenue' => [], 'refunded' => 0, 'free' => 0]);
        $rows = ThemePurchase::withoutGlobalScopes()->toBase()
            ->whereIn('status', [PaymentStatus::Paid->value, PaymentStatus::Refunded->value])
            ->groupBy('theme_key', 'currency', 'status', 'gateway')
            ->selectRaw('theme_key, currency, status, gateway, COUNT(*) as purchases, SUM(price_paid) as amount')->get();

        foreach ($rows as $row) {
            $total = &$totals[$row->theme_key];
            $total ??= ['sales' => 0, 'revenue' => [], 'refunded' => 0, 'free' => 0]; // a theme that no longer exists
            if ($row->gateway === ThemePurchase::GATEWAY_EXISTING) {
                $total['free'] += $row->purchases;
            } elseif ($row->status === PaymentStatus::Refunded->value) {
                $total['refunded'] += $row->purchases;
            } else {
                $total['sales'] += $row->purchases;
                $total['revenue'][$row->currency] = ($total['revenue'][$row->currency] ?? 0) + (float) $row->amount;
            }
            unset($total);
        }

        return $totals;
    }

    /** Themes a store paid for more than once, e.g. in two tabs. @return list<array{int, string}> [tenant id, theme key] */
    public function paidTwice(array $tenantIds): array
    {
        return $this->owners()->whereIn('tenant_id', $tenantIds)->where('gateway', '!=', ThemePurchase::GATEWAY_EXISTING)
            ->groupBy('tenant_id', 'theme_key')->havingRaw('COUNT(*) > 1')->toBase()->get(['tenant_id', 'theme_key'])
            ->map(fn ($row) => [(int) $row->tenant_id, $row->theme_key])->all();
    }

    private function giveToCurrentUsers(Theme $theme, ThemeListing $listing): void
    {
        $owners = $this->owners()->where('theme_key', $theme->key)->whereNotNull('tenant_id')->select('tenant_id');

        Tenant::where('theme', $theme->key)->whereNotIn('id', $owners)->get(['id', 'slug'])
            ->each(fn (Tenant $tenant) => $this->give($tenant, $listing));
    }

    private function give(Tenant $tenant, ThemeListing $listing): ThemePurchase
    {
        return ThemePurchase::create([
            'tenant_id' => $tenant->id,
            'tenant_slug' => $tenant->slug,
            'theme_key' => $listing->theme_key,
            'price_paid' => 0,
            'currency' => $listing->currency,
            'status' => PaymentStatus::Paid,
            'gateway' => ThemePurchase::GATEWAY_EXISTING,
        ]);
    }

    private function owners()
    {
        return ThemePurchase::withoutGlobalScopes()->where('status', PaymentStatus::Paid);
    }
}
