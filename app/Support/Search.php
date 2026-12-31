<?php

namespace App\Support;

use Illuminate\Contracts\Database\Query\Builder;

/** Search text for the lists of the store admin and the storefront. */
final class Search
{
    /** A LIKE pattern for "contains $text", with % and _ taken literally. */
    public static function contains(string $text): string
    {
        return '%' . addcslashes($text, '\\%_') . '%';
    }

    /**
     * Also match a phone number however it was written: 0300 1234567 finds
     * +92 300-1234567. Does nothing when $text isn't a phone number.
     */
    public static function orPhone(Builder $query, string $column, string $text): Builder
    {
        $digits = ltrim(preg_replace('/\D/', '', $text), '0');
        if (! preg_match('/^[\d\s()+.-]+$/', $text) || strlen($digits) < 5) {
            return $query;
        }
        $column = $query->getGrammar()->wrap($column);

        return $query->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE({$column}, ' ', ''), '-', ''), '(', ''), ')', '') LIKE ?", ["%{$digits}%"]);
    }
}
