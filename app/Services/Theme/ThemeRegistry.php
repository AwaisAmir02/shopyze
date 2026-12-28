<?php

namespace App\Services\Theme;

use App\Models\Tenant;

/** The themes a store can use, in the order they are offered. */
class ThemeRegistry
{
    /** @var array<string, Theme> */
    private array $themes = [];

    public function __construct()
    {
        foreach (config('themes.themes') as $key => $config) {
            $this->themes[$key] = Theme::fromConfig($key, $config);
        }
    }

    /** @return array<string, Theme> key => theme */
    public function all(): array
    {
        return $this->themes;
    }

    public function find(?string $key): ?Theme
    {
        return $this->themes[$key] ?? null;
    }

    /** The store's theme; the default one if its theme no longer exists. */
    public function forStore(Tenant $tenant): Theme
    {
        return $this->find($tenant->theme) ?? $this->default();
    }

    public function default(): Theme
    {
        return $this->themes[config('themes.default')];
    }
}
