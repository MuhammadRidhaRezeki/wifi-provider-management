<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a CSV download without loading every row into memory.
 *
 * Two details matter for files an admin opens in a spreadsheet:
 *
 * - A UTF-8 byte order mark is written first, so Excel renders
 *   non-ASCII names correctly instead of mojibake.
 * - Cells starting with `=`, `+`, `-`, `@`, a tab or a carriage
 *   return are prefixed with a single quote. Spreadsheet apps treat
 *   those leading characters as the start of a formula, and a
 *   customer name is user input — without the guard, a name like
 *   `=HYPERLINK(...)` would execute when the file is opened
 *   (CSV formula injection).
 */
class CsvExport
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<list<string|int|null>>  $rows
     */
    public static function download(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);

            foreach ($rows as $row) {
                fputcsv($out, array_map(self::guardCell(...), $row));
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private static function guardCell(string|int|null $value): string|int|null
    {
        if (is_string($value) && $value !== '' && str_contains("=+-@\t\r", $value[0])) {
            return "'".$value;
        }

        return $value;
    }
}
