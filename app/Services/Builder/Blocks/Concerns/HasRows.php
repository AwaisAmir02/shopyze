<?php

namespace App\Services\Builder\Blocks\Concerns;

use Illuminate\Http\Request;

/** For blocks whose config is a list of rows (slides, tabs, images...). */
trait HasRows
{
    /**
     * Rows from the section form, which sends one array per column. A row
     * whose first field is empty is dropped.
     *
     * @param  array<string, string>  $columns  form field => row key
     * @param  list<string>  $intKeys  row keys to cast to int
     */
    protected function rowsFromForm(Request $request, array $columns, array $intKeys = []): array
    {
        $values = [];
        foreach ($columns as $field => $key) {
            $values[$key] = $request->input($field, []);
        }

        $rows = [];
        $count = max(array_map('count', $values) ?: [0]);
        for ($i = 0; $i < $count; $i++) {
            $row = [];
            foreach ($values as $key => $column) {
                $row[$key] = $this->castCell($column[$i] ?? null, in_array($key, $intKeys, true));
            }
            if (filled(reset($row))) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * Rows from the builder, each reduced to $keys. A row is dropped when
     * every one of its $needed keys is empty.
     *
     * @param  list<string>  $keys
     * @param  list<string>  $needed
     * @param  list<string>  $intKeys
     */
    protected function cleanRows(mixed $rows, array $keys, array $needed, array $intKeys = []): array
    {
        $clean = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $out = [];
            foreach ($keys as $key) {
                $out[$key] = $this->castCell($row[$key] ?? null, in_array($key, $intKeys, true));
            }
            if (collect($needed)->contains(fn ($key) => filled($out[$key]))) {
                $clean[] = $out;
            }
        }

        return $clean;
    }

    private function castCell(mixed $value, bool $int): mixed
    {
        return $int && $value !== null && $value !== '' ? (int) $value : $value;
    }
}
