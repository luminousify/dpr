<?php

namespace App\Services\Export;

use App\Models\AdminUser;
use App\Repositories\DprRepository;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DprExcelExportService
{
    public function __construct(
        private readonly DprRepository $repository,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function fetchMonthRows(int $month, int $year, string $shift, AdminUser $user): array
    {
        $start = sprintf('%04d-%02d-01', $year, $month);
        $end = date('Y-m-t', strtotime($start) ?: time());
        $kanitScope = strtolower((string) $user->posisi) === 'kanit'
            ? (string) $user->nama_actor
            : null;

        return DprExportMapper::sortRows(
            $this->repository->listProductionPivot($start, $end, $shift, $kanitScope),
        );
    }

    /**
     * Streams a genuine .xlsx workbook via PhpSpreadsheet.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    public function streamXlsx(array $rows, int $month, int $year): StreamedResponse
    {
        $monthName = date('F', strtotime(sprintf('%04d-%02d-01', $year, $month)) ?: time());
        $filename = "DPR_Export_{$monthName}_{$year}.xlsx";

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr("DPR {$monthName} {$year}", 0, 31));

        $headers = DprExportMapper::headers();
        foreach ($headers as $idx => $title) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}1", $title);
        }

        $rowNum = 2;
        foreach ($rows as $i => $item) {
            $mapped = DprExportMapper::mapRow($i + 1, $item);
            foreach ($mapped as $idx => $value) {
                $col = Coordinate::stringFromColumnIndex($idx + 1);
                $sheet->setCellValue("{$col}{$rowNum}", $value);
            }
            $rowNum++;
        }

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
