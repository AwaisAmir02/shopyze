<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** CSV files that spreadsheet programs open correctly and that can't run formulas in them. */
final class Csv
{
    /** @param iterable<array<int, mixed>> $rows */
    public static function download(string $filename, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so that Excel reads it as UTF-8
            fputcsv($out, $header, escape: '');
            foreach ($rows as $row) {
                fputcsv($out, array_map(self::safe(...), $row), escape: '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Shoppers' texts end up in these files: one that a spreadsheet would run as a formula gets a ' in front. */
    public static function safe(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) && ! preg_match('/^[+-]?[\d .()-]+$/', $value) ? "'" . $value : $value;
    }

    /** What safe() was given. */
    public static function plain(string $value): string
    {
        return preg_replace("/^'(?=[=+\\-@\\t\\r])/", '', $value);
    }
}
