<?php

namespace App\Traits;

use Illuminate\Support\Str;

/**
 * Slug generation shared by Page, Post and Category: a slug derived from a
 * title that no other row of the same store uses (the models are
 * tenant-scoped), e.g. "about-us", "about-us-2". Pass $tenantId to check a
 * specific store's rows instead of the bound one (e.g. while provisioning).
 */
trait HasUniqueSlug
{
    public static function uniqueSlug(string $title, ?int $ignoreId = null, ?int $tenantId = null): string
    {
        $base = rtrim(Str::limit(Str::slug($title), 90, ''), '-') ?: strtolower(class_basename(static::class));
        $slug = $base;
        $n = 2;

        $query = fn () => $tenantId !== null
            ? static::withoutGlobalScopes()->where('tenant_id', $tenantId)
            : static::query();

        while ($query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base . '-' . $n++;
        }

        return $slug;
    }
}
