<?php

namespace App\Http\Controllers\Export;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Services\Export\DprCsvExportService;
use App\Services\Export\DprExcelExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(
        private readonly DprExcelExportService $excelService,
        private readonly DprCsvExportService $csvService,
    ) {}

    public function index(Request $request): Response|RedirectResponse|StreamedResponse
    {
        /** @var AdminUser $user */
        $user = Auth::guard('admin')->user();

        if ($request->isMethod('post')) {
            $month = (int) $request->input('month', 0);
            $year = (int) $request->input('year', 0);
            $shift = (string) ($request->input('shift') ?: 'All');

            if ($month < 1 || $month > 12 || $year < 2000) {
                return redirect('/c_export/index')->with('error', 'Please select both month and year.');
            }

            if ($request->filled('view_export')) {
                return redirect("/c_export/view_month_data/{$month}/{$year}/".rawurlencode($shift));
            }

            $rows = $this->excelService->fetchMonthRows($month, $year, $shift, $user);
            if ($rows === []) {
                return redirect('/c_export/index')
                    ->with('error', "No data found for {$year}-".str_pad((string) $month, 2, '0', STR_PAD_LEFT)." (shift: {$shift}).");
            }

            if ($request->filled('export_csv')) {
                return $this->csvService->streamCsv($rows, $month, $year);
            }

            return $this->excelService->streamXlsx($rows, $month, $year);
        }

        return Inertia::render('export/index', [
            'aktif' => 'export',
            'defaultMonth' => (int) date('m'),
            'defaultYear' => (int) date('Y'),
        ]);
    }

    public function viewMonthData(
        ?int $month = null,
        ?int $year = null,
        string $shift = 'All',
    ): Response {
        /** @var AdminUser $user */
        $user = Auth::guard('admin')->user();

        $m = ($month !== null && $month >= 1 && $month <= 12) ? $month : (int) date('m');
        $y = ($year !== null && $year >= 2000) ? $year : (int) date('Y');
        $cleanShift = rawurldecode($shift) ?: 'All';

        return Inertia::render('export/month-preview', [
            'aktif' => 'export',
            'month' => $m,
            'year' => $y,
            'shift' => $cleanShift,
            'rows' => $this->excelService->fetchMonthRows($m, $y, $cleanShift, $user),
        ]);
    }
}
