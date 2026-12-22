<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Reports\GlobalReportService;
use App\Services\Reports\ProductMonthlyExportService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GlobalReportController extends Controller
{
    public function __construct(
        private readonly GlobalReportService $service,
        private readonly ProductMonthlyExportService $productExportService,
    ) {}

    public function sevendata(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => sprintf('Seven Data Production (%04d-%02d)', $year, $month),
            'filterUrl' => '/c_report/sevendata',
            'filterMode' => 'month',
            'tahun' => $year,
            'bulan' => $month,
            'chartKey' => 'qty_ok',
            'chartLabelKey' => 'label',
            'rows' => $this->service->sevenData($year, $month),
        ]);
    }

    public function productionPpm(Request $request): Response
    {
        $year = $this->parseYear($request);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Production & PPM ({$year})",
            'filterUrl' => '/c_report/productionPPM',
            'filterMode' => 'year',
            'tahun' => $year,
            'bulan' => (int) date('m'),
            'chartKey' => 'ppm',
            'chartLabelKey' => 'bulan',
            'rows' => $this->service->productionPpm($year),
        ]);
    }

    public function productionQtyQuartal(Request $request): Response
    {
        $year = $this->parseYear($request);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Production Qty Quartal ({$year})",
            'filterUrl' => '/c_report/production_qty_quartal',
            'filterMode' => 'year',
            'tahun' => $year,
            'bulan' => (int) date('m'),
            'chartKey' => 'total_ok',
            'chartLabelKey' => 'bulan',
            'rows' => $this->service->productionPpm($year),
        ]);
    }

    public function productionQtyPpmDetail(Request $request): Response
    {
        $year = $this->parseYear($request);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Production Qty & PPM Detail ({$year})",
            'filterUrl' => '/c_report/production_qty_ppm_detail',
            'filterMode' => 'year',
            'tahun' => $year,
            'bulan' => (int) date('m'),
            'rows' => $this->service->ppmDetail($year),
        ]);
    }

    public function worstDefectByPpm(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => sprintf('Worst Defect by PPM (%04d-%02d)', $year, $month),
            'filterUrl' => '/c_report/worst_defect_by_ppm',
            'filterMode' => 'month',
            'tahun' => $year,
            'bulan' => $month,
            'chartKey' => 'ppm',
            'chartLabelKey' => 'kode_product',
            'rows' => $this->service->worstDefectByPpm($year, $month),
        ]);
    }

    public function efesiencyMesin(Request $request): Response
    {
        $year = $this->parseYear($request);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Efisiensi Mesin ({$year})",
            'filterUrl' => '/c_report/efesiencyMesin',
            'filterMode' => 'year',
            'tahun' => $year,
            'bulan' => (int) date('m'),
            'rows' => $this->service->machineEfficiency($year),
        ]);
    }

    public function defect(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => sprintf('Defect Summary (%04d-%02d)', $year, $month),
            'filterUrl' => '/c_report/defect',
            'filterMode' => 'month',
            'tahun' => $year,
            'bulan' => $month,
            'chartKey' => 'total_ng',
            'chartLabelKey' => 'nama',
            'rows' => $this->service->defectSummary($year, $month),
        ]);
    }

    public function viewDetailNg(string $kategori, int $bulan): Response
    {
        $year = (int) date('Y');

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Detail NG Kategori: {$kategori} ({$bulan}/{$year})",
            'tahun' => $year,
            'bulan' => $bulan,
            'rows' => $this->service->defectByCategory($kategori, $bulan, $year),
        ]);
    }

    public function viewDetailNgByProduct(string $kode, int $tahun, ?int $bulan = null): Response
    {
        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Detail NG Produk: {$kode} ({$tahun})",
            'tahun' => $tahun,
            'bulan' => $bulan ?? (int) date('m'),
            'rows' => $this->service->defectByProduct($kode, $tahun, $bulan),
        ]);
    }

    public function viewDetailNgByKategori(string $nama, int $bulan): Response
    {
        $year = (int) date('Y');

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Detail NG: {$nama} ({$bulan}/{$year})",
            'tahun' => $year,
            'bulan' => $bulan,
            'rows' => $this->service->defectByName($nama, $bulan, $year),
        ]);
    }

    public function losstime(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);

        return Inertia::render('reports/global/losstime', [
            'aktif' => 'global',
            ...$this->service->losstimeOverview($year, $month),
        ]);
    }

    public function viewDetailLt(string $kategori, int $bulan): Response
    {
        $year = (int) date('Y');

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Detail Loss Time Kategori: {$kategori} ({$bulan}/{$year})",
            'tahun' => $year,
            'bulan' => $bulan,
            'rows' => $this->service->losstimeDetail($kategori, null, null, $bulan, $year),
        ]);
    }

    public function viewDetailLtByProduct(string $kode, int $bulan): Response
    {
        $year = (int) date('Y');

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Detail Loss Time Produk: {$kode} ({$bulan}/{$year})",
            'tahun' => $year,
            'bulan' => $bulan,
            'rows' => $this->service->losstimeDetail(null, $kode, null, $bulan, $year),
        ]);
    }

    public function viewDetailLtByKategori(string $nama, int $bulan): Response
    {
        $year = (int) date('Y');

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Detail Loss Time: {$nama} ({$bulan}/{$year})",
            'tahun' => $year,
            'bulan' => $bulan,
            'rows' => $this->service->losstimeDetail(null, null, $nama, $bulan, $year),
        ]);
    }

    public function viewDetailLtByProductByName(string $kode, string $nama, int $bulan): Response
    {
        $year = (int) date('Y');

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Detail Loss Time {$kode} / {$nama} ({$bulan}/{$year})",
            'tahun' => $year,
            'bulan' => $bulan,
            'rows' => $this->service->losstimeDetail(null, $kode, $nama, $bulan, $year),
        ]);
    }

    public function analis(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => sprintf('Analisis Produksi (%04d-%02d)', $year, $month),
            'filterUrl' => '/c_report/analis',
            'filterMode' => 'month',
            'tahun' => $year,
            'bulan' => $month,
            'rows' => $this->service->sevenData($year, $month),
        ]);
    }

    public function kanitPerform(Request $request): Response
    {
        $dari = (string) ($request->input('tanggal_dari') ?: date('Y-m-01'));
        $sampai = (string) ($request->input('tanggal_sampai') ?: date('Y-m-d'));

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Performa Kanit ({$dari} s/d {$sampai})",
            'filterUrl' => '/c_report/kanit_perform',
            'filterMode' => 'range',
            'dari' => $dari,
            'sampai' => $sampai,
            'tahun' => (int) date('Y'),
            'bulan' => (int) date('m'),
            'chartKey' => 'total_ok',
            'chartLabelKey' => 'kanit',
            'rows' => $this->service->kanitPerformance($dari, $sampai),
        ]);
    }

    public function detailNg(string $dari, string $sampai, string $kanit): Response
    {
        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Detail NG Kanit {$kanit} ({$dari} s/d {$sampai})",
            'tahun' => (int) date('Y'),
            'bulan' => (int) date('m'),
            'rows' => $this->service->kanitDetailDl($dari, $sampai, $kanit, 'NG'),
        ]);
    }

    public function detailLt(string $dari, string $sampai, string $kanit): Response
    {
        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Detail Loss Time Kanit {$kanit} ({$dari} s/d {$sampai})",
            'tahun' => (int) date('Y'),
            'bulan' => (int) date('m'),
            'rows' => $this->service->kanitDetailDl($dari, $sampai, $kanit, 'LT'),
        ]);
    }

    public function reportAkunting(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => sprintf('Report Accounting (%04d-%02d)', $year, $month),
            'filterUrl' => '/c_report/report_akunting',
            'filterMode' => 'month',
            'tahun' => $year,
            'bulan' => $month,
            'rows' => $this->service->accountingSummary($year, $month),
        ]);
    }

    public function reportQtyByCust(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => sprintf('Production Qty by Customer (%04d-%02d)', $year, $month),
            'filterUrl' => '/c_report/report_qty_by_cust',
            'filterMode' => 'month',
            'tahun' => $year,
            'bulan' => $month,
            'chartKey' => 'total_ok',
            'chartLabelKey' => 'customer',
            'rows' => $this->service->qtyByCustomer($year, $month),
        ]);
    }

    public function reportQtyByCustYearly(Request $request): Response
    {
        $year = $this->parseYear($request);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Production Qty by Customer Yearly ({$year})",
            'filterUrl' => '/c_report/report_qty_by_cust_yearly',
            'filterMode' => 'year',
            'tahun' => $year,
            'bulan' => (int) date('m'),
            'chartKey' => 'total_ok',
            'chartLabelKey' => 'customer',
            'rows' => $this->service->qtyByCustomer($year, null),
        ]);
    }

    public function reportCt(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => sprintf('Cycle Time Report (%04d-%02d)', $year, $month),
            'filterUrl' => '/c_report/reportCT',
            'filterMode' => 'month',
            'tahun' => $year,
            'bulan' => $month,
            'rows' => $this->service->cycleTimeSummary($year, $month),
        ]);
    }

    public function reportCtDetail(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => sprintf('Cycle Time Detail (%04d-%02d)', $year, $month),
            'filterUrl' => '/c_report/reportCTDetail',
            'filterMode' => 'month',
            'tahun' => $year,
            'bulan' => $month,
            'rows' => $this->service->cycleTimeSummary($year, $month),
        ]);
    }

    public function cuttingTool(Request $request): Response
    {
        $dari = (string) ($request->input('tanggal_dari') ?: date('Y-m-01'));
        $sampai = (string) ($request->input('tanggal_sampai') ?: date('Y-m-d'));

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => "Cutting Tool Report ({$dari} s/d {$sampai})",
            'filterUrl' => '/c_report/cutting_tool',
            'filterMode' => 'range',
            'dari' => $dari,
            'sampai' => $sampai,
            'tahun' => (int) date('Y'),
            'bulan' => (int) date('m'),
            'chartKey' => 'usage_count',
            'chartLabelKey' => 'code',
            'rows' => $this->service->cuttingToolReport($dari, $sampai),
        ]);
    }

    public function reportDailyOk(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'global',
            'title' => sprintf('Daily OK Production (%04d-%02d)', $year, $month),
            'filterUrl' => '/c_report/report_daily_ok',
            'filterMode' => 'month',
            'tahun' => $year,
            'bulan' => $month,
            'chartKey' => 'total_ok',
            'chartLabelKey' => 'tanggal',
            'rows' => $this->service->dailyOkReport($year, $month),
        ]);
    }

    public function reportProductMonthly(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);
        $customer = is_string($request->input('customer')) ? $request->input('customer') : '';

        return Inertia::render('reports/global/product-monthly', [
            'aktif' => 'global',
            ...$this->service->productMonthly($year, $month, $customer),
        ]);
    }

    public function reportProductMonthlyExport(Request $request): StreamedResponse
    {
        $year = (int) $request->query('tahun', (string) date('Y'));
        $month = (int) $request->query('bulan', (string) date('m'));
        $customer = is_string($request->query('customer')) ? $request->query('customer') : null;

        if ($year < 2000 || $month < 1 || $month > 12) {
            abort(400, 'Missing required parameters');
        }

        return $this->productExportService->streamXlsx($year, $month, $customer);
    }

    private function parseYear(Request $request): int
    {
        $raw = (string) ($request->input('tahun') ?: date('Y'));
        $year = (int) substr($raw, 0, 4);

        return $year >= 2000 ? $year : (int) date('Y');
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
