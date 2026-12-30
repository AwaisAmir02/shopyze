<?php

namespace App\Traits;

use Illuminate\Support\Collection;

/** A "tags" column with the words a store files its records under: "summer, cotton". */
trait HasTags
{
    public const MAX_TAGS = 20;

    /** "Summer,cotton , summer" => "Summer, cotton"; null for none. */
    public static function cleanTags(?string $tags): ?string
    {
        return collect(preg_split('/[,\n]/', (string) $tags))
            ->map(fn ($tag) => trim(preg_replace('/\s+/u', ' ', $tag)))->filter(fn ($tag) => $tag !== '')
            ->unique(fn ($tag) => mb_strtolower($tag))->join(', ') ?: null;
    }

    public static function tagRules(): array
    {
        return ['nullable', 'string', function ($attribute, $value, $fail) {
            $tags = explode(', ', (string) self::cleanTags($value));
            if (count($tags) > self::MAX_TAGS || max(array_map(mb_strlen(...), $tags)) > 40) {
                $fail('A ' . strtolower(class_basename(static::class)) . ' can have at most ' . self::MAX_TAGS . ' tags of up to 40 letters each.');
            }
        }];
    }

    /** Every tag the store uses, by name. */
    public static function usedTags(): Collection
    {
        return static::whereNotNull('tags')->distinct()->pluck('tags')->flatMap(fn ($tags) => explode(', ', $tags))
            ->unique(fn ($tag) => mb_strtolower($tag))->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    /** @return array<int, string> */
    public function tagList(): array
    {
        return $this->tags ? explode(', ', $this->tags) : [];
    }

    /** One more, unless it has it or has the most it can have. */
    public function addTag(string $tag): void
    {
        $tags = self::cleanTags(implode(', ', [...$this->tagList(), $tag]));
        if ($tags !== $this->tags && count(explode(', ', (string) $tags)) <= self::MAX_TAGS) {
            $this->update(['tags' => $tags]);
        }
    }

    public function scopeWithTag($query, string $tag): void
    {
        $query->whereRaw("CONCAT(', ', tags, ', ') LIKE ?", ['%, ' . addcslashes($tag, '%_\\') . ', %']);
    }
}
