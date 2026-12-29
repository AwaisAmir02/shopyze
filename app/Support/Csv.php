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

    /**
     * The rows of an uploaded file, the first with the column names: row number => cells.
     *
     * @return \Generator<int, array<int, string>>
     */
    public static function rows(string $path): \Generator
    {
        $text = (string) file_get_contents($path);
        $text = str_starts_with($text, "\xEF\xBB\xBF") ? substr($text, 3) : $text;
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252'); // what Excel saves as plain "CSV"
        }
        $first = strtok($text, "\r\n") ?: '';
        // Some countries' spreadsheets separate by semicolon or tab.
        $separator = collect([',', ';', "\t"])->sortByDesc(fn ($s) => substr_count($first, $s))->first();

        $file = fopen('php://temp', 'r+');
        fwrite($file, preg_replace('/\r\n?/', "\n", $text));
        rewind($file);
        for ($row = 1; ($cells = fgetcsv($file, null, $separator, escape: '')) !== false; $row++) {
            yield $row => array_map(strval(...), $cells);
        }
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
