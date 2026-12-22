<?php

namespace App\Services\Reports;

use App\Repositories\ReportRepository;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductMonthlyExportService
{
    public function __construct(
        private readonly ReportRepository $repository,
    ) {}

    public function streamXlsx(int $year, int $month, ?string $customer = null): StreamedResponse
    {
        $summary = $this->repository->productMonthlySummary($year, $month, $customer);
        $ngDetail = $this->repository->productMonthlyNgDetail($year, $month, $customer);

        /** @var array<string, array<string, float>> $ngLookup */
        $ngLookup = [];
        /** @var array<string, bool> $ngTypesSet */
        $ngTypesSet = [];

        foreach ($ngDetail as $row) {
            $kp = is_scalar($row['kode_product'] ?? null) ? (string) $row['kode_product'] : '';
            $type = is_scalar($row['ng_type'] ?? null) ? (string) $row['ng_type'] : '';
            $qty = is_numeric($row['qty_ng'] ?? null) ? (float) $row['qty_ng'] : 0.0;
            if ($kp === '' || $type === '') {
                continue;
            }
            $ngLookup[$kp][$type] = $qty;
            $ngTypesSet[$type] = true;
        }

        $ngTypes = array_keys($ngTypesSet);
        sort($ngTypes);

        $headers = array_merge(
            ['No', 'Kode Product', 'Nama Product', 'Customer', 'Total OK', 'Total NG', 'Total LT', 'Total Runner'],
            $ngTypes,
        );

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(sprintf('Product %04d-%02d', $year, $month));

        foreach ($headers as $idx => $title) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}1", $title);
        }

        $rowNum = 2;
        foreach ($summary as $i => $item) {
            $kp = is_scalar($item['kode_product'] ?? null) ? (string) $item['kode_product'] : '';
            $values = [
                $i + 1,
                $kp,
                $item['nama_product'] ?? '',
                $item['customer'] ?? '',
                $item['total_ok'] ?? 0,
                $item['total_ng'] ?? 0,
                $item['total_lt'] ?? 0,
                $item['total_runner'] ?? 0,
            ];

            foreach ($ngTypes as $ngType) {
                $values[] = $ngLookup[$kp][$ngType] ?? 0;
            }

            foreach ($values as $idx => $val) {
                $col = Coordinate::stringFromColumnIndex($idx + 1);
                $sheet->setCellValue("{$col}{$rowNum}", $val);
            }
            $rowNum++;
        }

        $filename = sprintf('Product_Monthly_%04d_%02d.xlsx', $year, $month);

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
