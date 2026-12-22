<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Reports\GlobalReportService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductivityReportController extends Controller
{
    public function __construct(
        private readonly GlobalReportService $service,
    ) {}

    public function productivity(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);

        return Inertia::render('reports/global/productivity', [
            'aktif' => 'global',
            ...$this->service->productivityOverview($year, $month),
        ]);
    }

    public function quartal(Request $request): Response
    {
        $year = (int) substr((string) ($request->input('tahun') ?: date('Y')), 0, 4);
        $bundle = $this->service->productivityQuartal($year);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Productivity Quartal ({$year})",
            'filterUrl' => '/c_report/productivity_quartal',
            'filterMode' => 'year',
            'tahun' => $year,
            'bulan' => (int) date('m'),
            'rows' => $bundle['q1'],
            'extraSections' => [
                ['label' => 'Quartal 2', 'rows' => $bundle['q2']],
                ['label' => 'Quartal 3', 'rows' => $bundle['q3']],
            ],
        ]);
    }

    public function annual(): Response
    {
        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => 'Annual Productivity',
            'tahun' => (int) date('Y'),
            'bulan' => (int) date('m'),
            'rows' => $this->service->annualProductivity(),
        ]);
    }

    public function detail(Request $request): Response
    {
        $year = (int) substr((string) ($request->input('tahun') ?: date('Y')), 0, 4);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Productivity Detail ({$year})",
            'filterUrl' => '/c_report/productivity_detail',
            'filterMode' => 'year',
            'tahun' => $year,
            'bulan' => (int) date('m'),
            'rows' => $this->service->productivityDetail($year),
        ]);
    }

    public function detailByPartByMonth(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => sprintf('Productivity by Part (%04d-%02d)', $year, $month),
            'filterUrl' => '/c_report/productivity_detail_by_part_by_month',
            'filterMode' => 'month',
            'tahun' => $year,
            'bulan' => $month,
            'rows' => $this->service->productivityByPartMonth($year, $month),
        ]);
    }

    public function summaryByPart(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => sprintf('Summary Production by Part (%04d-%02d)', $year, $month),
            'filterUrl' => '/c_report/summary_prod_by_part',
            'filterMode' => 'month',
            'tahun' => $year,
            'bulan' => $month,
            'rows' => $this->service->summaryProdByPart($year, $month),
        ]);
    }

    public function worstGrossNett(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);
        $overview = $this->service->productivityOverview($year, $month);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => sprintf('Worst Gross & Nett (%04d-%02d)', $year, $month),
            'filterUrl' => '/c_report/worst_gross_nett',
            'filterMode' => 'month',
            'tahun' => $year,
            'bulan' => $month,
            'rows' => $overview['worstNett'],
            'extraSections' => [
                ['label' => 'Worst Gross CT', 'rows' => $overview['worstGross']],
            ],
        ]);
    }

    public function byMonth(Request $request): Response
    {
        $year = (int) substr((string) ($request->input('tahun') ?: date('Y')), 0, 4);
        $overview = $this->service->productivityOverview($year, (int) date('m'));

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Productivity by Month ({$year})",
            'filterUrl' => '/c_report/productivity_by_month',
            'filterMode' => 'year',
            'tahun' => $year,
            'bulan' => (int) date('m'),
            'rows' => $overview['monthly'],
        ]);
    }

    /**
     * Fixes CI3 defect: no stray `echo` before Inertia response.
     */
    public function byPartByMachineByMonth(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => sprintf('Productivity by Part & Machine (%04d-%02d)', $year, $month),
            'filterUrl' => '/c_report/productivity_by_part_by_machine_by_month',
            'filterMode' => 'month',
            'tahun' => $year,
            'bulan' => $month,
            'rows' => $this->service->productivityByPartMachineMonth($year, $month),
        ]);
    }

    public function viewDetailWorstNett(string $kode, int $bulan): Response
    {
        $year = (int) date('Y');

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Detail Worst Nett - {$kode} ({$bulan}/{$year})",
            'tahun' => $year,
            'bulan' => $bulan,
            'rows' => $this->service->detailByPart(rawurldecode($kode), $bulan, $year),
        ]);
    }

    public function viewDetailWorstGross(string $kode, int $bulan): Response
    {
        $year = (int) date('Y');

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Detail Worst Gross - {$kode} ({$bulan}/{$year})",
            'tahun' => $year,
            'bulan' => $bulan,
            'rows' => $this->service->detailByPart(rawurldecode($kode), $bulan, $year),
        ]);
    }

    public function viewDetailByPart(string $kode, int $bulan): Response
    {
        $year = (int) date('Y');

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Detail Part - {$kode} ({$bulan}/{$year})",
            'tahun' => $year,
            'bulan' => $bulan,
            'rows' => $this->service->detailByPart(rawurldecode($kode), $bulan, $year),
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
