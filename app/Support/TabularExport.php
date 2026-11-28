<?php

namespace App\Support;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Synchronous CSV / XLSX download for admin exports (no queue worker needed on shared hosting).
 * Values beginning with = + - @ are prefixed with ' to prevent spreadsheet formula injection.
 */
class TabularExport
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<array<int, mixed>>  $rows
     */
    public static function download(string $basename, array $headers, iterable $rows, string $format = 'csv'): StreamedResponse
    {
        $format = $format === 'xlsx' ? 'xlsx' : 'csv';
        $filename = $basename.'-'.now()->format('Ymd-His').'.'.$format;

        return response()->streamDownload(function () use ($headers, $rows, $format) {
            if ($format === 'xlsx') {
                $writer = new XlsxWriter;
                $writer->openToFile('php://output');
                $writer->addRow(Row::fromValues($headers));
                foreach ($rows as $row) {
                    $writer->addRow(Row::fromValues(array_map([self::class, 'clean'], $row)));
                }
                $writer->close();

                return;
            }

            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel opens ₹ etc. correctly
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, array_map([self::class, 'clean'], $row));
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => $format === 'xlsx'
                ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                : 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public static function clean(mixed $value): mixed
    {
        if ($value instanceof \BackedEnum) {
            $value = $value instanceof \Filament\Support\Contracts\HasLabel ? $value->getLabel() : $value->value;
        } elseif ($value instanceof \DateTimeInterface) {
            $value = $value->format('Y-m-d H:i:s');
        } elseif (is_bool($value)) {
            $value = $value ? 'Yes' : 'No';
        }

        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
