<?php

namespace App\Support\Exports;

use Symfony\Component\HttpFoundation\StreamedResponse;

final class SafeCsvWriter
{
    public function stream(iterable $rows, string $filename): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$this->safeFilename($filename).'"; filename*=UTF-8\'\''.rawurlencode($filename),
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ];

        return response()->stream(function () use ($rows): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");

            foreach ($rows as $row) {
                fputcsv(
                    $handle,
                    array_map(fn (mixed $value): string|int|float => $this->cell($value), $row),
                    ',',
                    '"',
                    '\\',
                    PHP_EOL,
                );
            }

            fclose($handle);
        }, 200, $headers);
    }

    private function cell(mixed $value): string|int|float
    {
        if (is_int($value) || is_float($value)) {
            return $value;
        }

        return SafeCellValue::text($value);
    }

    private function safeFilename(string $filename): string
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '-', $filename) ?? 'reporte.csv';

        return trim($safe, '-');
    }
}
