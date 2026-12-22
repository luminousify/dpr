<?php

namespace App\Services\Reports;

use App\Repositories\DprRepository;
use App\Repositories\ReportRepository;

class ProductionReportService
{
    public function __construct(
        private readonly ReportRepository $reportRepository,
        private readonly DprRepository $dprRepository,
    ) {}

    /**
     * @return array{
     *   judul: string,
     *   jenis: string,
     *   name: string,
     *   tahun: int,
     *   bulan: int,
     *   pilihan: int,
     *   rows: list<array<string, mixed>>
     * }
     */
    public function buildProductionSummary(string $jenis, string $name, string $tahunInput, int $pilihan): array
    {
        $decodedName = rawurldecode($name);
        $year = (int) substr($tahunInput, 0, 4);
        $month = (int) substr($tahunInput, 5, 2);
        if ($year < 2000) {
            $year = (int) date('Y');
        }
        if ($month < 1 || $month > 12) {
            $month = (int) date('m');
        }

        if ($decodedName === 'Total Dispose') {
            $jenis = 'qty_ng';
            $pilihan = 5;
        }

        $rows = match ($pilihan) {
            5 => $this->reportRepository->productionSummaryByYear($year, $jenis),
            6 => $this->reportRepository->productionSummaryByCustomer($year, $month, $jenis),
            default => $this->reportRepository->productionSummaryByMonth($year, $month, $jenis),
        };

        return [
            'judul' => 'Reporting Production '.$decodedName,
            'jenis' => $jenis,
            'name' => $decodedName,
            'tahun' => $year,
            'bulan' => $month,
            'pilihan' => $pilihan,
            'rows' => $rows,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function dailyNgPrintRows(string $date): array
    {
        return $this->dprRepository->listDailyNgReport($date);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function monthlyNgPrintRows(int $year, int $month): array
    {
        return $this->dprRepository->listMonthlyNgReport($year, $month);
    }
}
