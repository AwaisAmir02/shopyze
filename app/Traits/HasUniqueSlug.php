<?php

namespace App\Traits;

use Illuminate\Support\Str;

/**
 * Slug generation shared by Page and Post: a slug derived from a title that
 * no other row of the current store uses (both models are tenant-scoped),
 * e.g. "about-us", "about-us-2".
 */
trait HasUniqueSlug
{
    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($title), 90, '') ?: strtolower(class_basename(static::class));
        $slug = $base;
        $n = 2;

        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base . '-' . $n++;
        }

        return $slug;
    }
}
