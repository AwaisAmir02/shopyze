<?php

namespace App\Services\Theme;

use App\Exceptions\ThemeNotPurchased;
use App\Models\Tenant;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Changes a store's theme. The color columns always hold the colors in use;
 * those of the theme being left are kept in theme_settings, as
 * {"<theme>": {"colors": {...}}}, and come back with it. The store's other
 * choices for a theme (ThemeStyle) are always kept there.
 */
class ThemeSwitcher
{
    public function __construct(private ThemeRegistry $themes, private ThemeSales $sales)
    {
    }

    /** @throws ThemeNotPurchased when the theme is for sale and the store doesn't own it */
    public function switch(Tenant $tenant, Theme $theme): void
    {
        DB::transaction(function () use ($tenant, $theme) {
            // Two switches at once must not save one theme's colors as another's.
            $store = Tenant::lockForUpdate()->findOrFail($tenant->id);
            $current = $this->themes->forStore($store);
            if ($current->key === $theme->key) {
                return;
            }
            if (isset($this->sales->locked($store)[$theme->key])) {
                throw new ThemeNotPurchased($theme);
            }

            $settings = $store->theme_settings ?? [];
            $settings[$current->key]['colors'] = $store->only(Theme::COLORS);
            $store->update(['theme' => $theme->key, 'theme_settings' => $settings] + $this->colors($store, $theme));
        });

        $tenant->refresh();
    }

    /** Save the store's style choices for the theme it uses; the other themes keep theirs. */
    public function saveStyle(Tenant $tenant, array $style): void
    {
        DB::transaction(function () use ($tenant, $style) {
            $store = Tenant::lockForUpdate()->findOrFail($tenant->id);
            $settings = $store->theme_settings ?? [];
            $settings[$this->themes->forStore($store)->key]['style'] = ThemeStyle::clean($style);
            $store->update(['theme_settings' => $settings]);
        });

        $tenant->refresh();
    }

    /** The store as it would look in this theme, without switching to it. */
    public function preview(Tenant $tenant, Theme $theme): StoreTheme
    {
        return new StoreTheme($theme, $this->colors($tenant, $theme), ThemeStyle::of($tenant, $theme));
    }

    /**
     * The store's colors in a theme: those in use now, those it had when it
     * last used the theme, or the theme's own.
     *
     * @return array<string, string>
     */
    private function colors(Tenant $tenant, Theme $theme): array
    {
        $saved = $this->themes->forStore($tenant)->key === $theme->key
            ? array_filter($tenant->only(Theme::COLORS))
            : $tenant->theme_settings[$theme->key]['colors'] ?? [];

        return Arr::only($saved, Theme::COLORS) + $theme->colors;
    }
}
