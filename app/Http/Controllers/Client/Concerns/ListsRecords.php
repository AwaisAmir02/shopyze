<?php

namespace App\Http\Controllers\Client\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** What the lists of the store admin share: search text, sorting by a column (?sort=price or ?sort=-price). */
trait ListsRecords
{
    /** A filter from the address; '' when it is missing or not a text. */
    protected function filterText(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? trim(mb_substr($value, 0, 100)) : '';
    }

    /** A LIKE pattern for "contains $text", with % and _ taken literally. */
    protected function contains(string $text): string
    {
        return '%' . addcslashes($text, '\\%_') . '%';
    }

    /** Sort by the asked column of $columns (name in the address => column); id settles ties. */
    protected function applySort(Builder $query, Request $request, array $columns, string $default): Builder
    {
        $sort = $this->filterText($request, 'sort') ?: $default;
        if (! isset($columns[ltrim($sort, '-')])) {
            $sort = $default;
        }
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';

        return $query->orderBy($columns[ltrim($sort, '-')], $direction)->orderBy($query->qualifyColumn('id'), $direction);
    }
}
