<?php

namespace App\Services\Export;

use Symfony\Component\HttpFoundation\StreamedResponse;

class DprCsvExportService
{
    /**
     * Streams UTF-8 BOM CSV matching exact legacy C_export columns and sorting.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    public function streamCsv(array $rows, int $month, int $year): StreamedResponse
    {
        $monthName = date('F', strtotime(sprintf('%04d-%02d-01', $year, $month)) ?: time());
        $filename = "DPR_Export_{$monthName}_{$year}.csv";

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            // UTF-8 BOM so Excel parses characters cleanly
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, DprExportMapper::headers());

            foreach ($rows as $idx => $item) {
                $mapped = DprExportMapper::mapRow($idx + 1, $item);
                $csvRow = [];
                foreach ($mapped as $cell) {
                    $csvRow[] = is_scalar($cell) ? (string) $cell : '';
                }
                fputcsv($out, $csvRow);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function streamTemplate(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, DprExportMapper::headers());
            fclose($out);
        }, 'dpr_csv_import_template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
