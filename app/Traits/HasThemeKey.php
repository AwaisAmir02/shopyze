<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Casts\Attribute;

/** For listings and purchases of themes: $model->theme_key is their product_key. Queries use product_key. */
trait HasThemeKey
{
    public function initializeHasThemeKey(): void
    {
        $this->mergeFillable(['theme_key']);
    }

    protected function themeKey(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->product_key,
            set: fn (string $key) => ['product_key' => $key],
        );
    }
}
