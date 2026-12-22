<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Reports\GlobalReportService;
use App\Services\Reports\ProductionReportService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DprReportController extends Controller
{
    public function __construct(
        private readonly ProductionReportService $productionReportService,
        private readonly GlobalReportService $globalReportService,
    ) {}

    public function report(Request $request, string $jenis, string $name): Response
    {
        $tahunInput = (string) ($request->input('tahun') ?: date('Y-m'));
        $pilihan = (int) $request->input('pilihan', 0);

        return Inertia::render('reports/production-summary', [
            'aktif' => 'report',
            ...$this->productionReportService->buildProductionSummary($jenis, $name, $tahunInput, $pilihan),
        ]);
    }

    public function productivity(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);

        return Inertia::render('reports/global/productivity', [
            'aktif' => 'report',
            ...$this->globalReportService->productivityOverview($year, $month),
        ]);
    }

    public function productivityDetail(Request $request): Response
    {
        $year = (int) substr((string) ($request->input('tahun') ?: date('Y')), 0, 4);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Productivity Detail ({$year})",
            'filterUrl' => '/c_dpr/productivity_detail',
            'filterMode' => 'year',
            'tahun' => $year,
            'bulan' => (int) date('m'),
            'rows' => $this->globalReportService->productivityDetail($year),
        ]);
    }

    public function productivityDetailByPartByMonth(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => sprintf('Productivity by Part (%04d-%02d)', $year, $month),
            'filterUrl' => '/c_dpr/productivity_detail_by_part_by_month',
            'filterMode' => 'month',
            'tahun' => $year,
            'bulan' => $month,
            'rows' => $this->globalReportService->productivityByPartMonth($year, $month),
        ]);
    }

    public function viewDetailWorstNett(string $kode, int $bulan): Response
    {
        $year = (int) date('Y');

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'report',
            'title' => "Detail Worst Nett - {$kode} (Bulan {$bulan}/{$year})",
            'tahun' => $year,
            'bulan' => $bulan,
            'rows' => $this->globalReportService->detailByPart(rawurldecode($kode), $bulan, $year),
        ]);
    }

    public function viewDetailWorstGross(string $kode, int $bulan): Response
    {
        $year = (int) date('Y');

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'report',
            'title' => "Detail Worst Gross - {$kode} (Bulan {$bulan}/{$year})",
            'tahun' => $year,
            'bulan' => $bulan,
            'rows' => $this->globalReportService->detailByPart(rawurldecode($kode), $bulan, $year),
        ]);
    }

    public function viewDetailByPart(string $kode, int $bulan): Response
    {
        $year = (int) date('Y');

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'report',
            'title' => "Detail Part - {$kode} (Bulan {$bulan}/{$year})",
            'tahun' => $year,
            'bulan' => $bulan,
            'rows' => $this->globalReportService->detailByPart(rawurldecode($kode), $bulan, $year),
        ]);
    }

    public function printNgReport(Request $request): Response
    {
        $date = (string) ($request->query('date') ?: date('Y-m-d'));
        $formatted = date('Y-m-d', strtotime($date) ?: time());

        return Inertia::render('reports/print-ng-daily', [
            'aktif' => 'report',
            'date' => $formatted,
            'title' => 'NG Report - '.date('d F Y', strtotime($formatted) ?: time()),
            'rows' => $this->productionReportService->dailyNgPrintRows($formatted),
        ]);
    }

    public function printNgMonthlyReport(Request $request): Response
    {
        $monthYear = (string) ($request->query('month') ?: date('Y-m'));
        $ts = strtotime($monthYear.'-01') ?: time();
        $year = (int) date('Y', $ts);
        $month = (int) date('m', $ts);

        return Inertia::render('reports/print-ng-monthly', [
            'aktif' => 'report',
            'monthYear' => sprintf('%04d-%02d', $year, $month),
            'title' => 'Monthly NG Report - '.date('F Y', $ts),
            'rows' => $this->productionReportService->monthlyNgPrintRows($year, $month),
        ]);
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function parseYearMonth(Request $request): array
    {
        $raw = (string) ($request->input('tahun') ?: date('Y-m'));
        $year = (int) substr($raw, 0, 4);
        $month = (int) substr($raw, 5, 2);

        return [
            $year >= 2000 ? $year : (int) date('Y'),
            ($month >= 1 && $month <= 12) ? $month : (int) date('m'),
        ];
    }
}
