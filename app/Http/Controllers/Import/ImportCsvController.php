<?php

namespace App\Http\Controllers\Import;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Services\Export\DprCsvExportService;
use App\Services\Import\DprCsvImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportCsvController extends Controller
{
    private const SESSION_KEY = 'csv_import_relative_path';

    public function __construct(
        private readonly DprCsvImportService $importService,
        private readonly DprCsvExportService $csvExportService,
    ) {}

    public function index(): Response
    {
        return Inertia::render('import-csv/index', [
            'aktif' => 'import',
        ]);
    }

    public function upload(Request $request): Response|RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $file = $request->file('csv_file');
        if ($file === null) {
            return redirect('/c_import_csv/index')->with('error', 'No CSV file uploaded.');
        }

        $relativePath = $file->store('imports', 'local');
        if ($relativePath === false) {
            return redirect('/c_import_csv/index')->with('error', 'Failed to store uploaded CSV.');
        }

        $fullPath = Storage::disk('local')->path($relativePath);
        $previewData = $this->importService->previewCsv($fullPath, 10);

        $request->session()->put(self::SESSION_KEY, $relativePath);

        return Inertia::render('import-csv/preview', [
            'aktif' => 'import',
            'previewData' => $previewData,
            'totalPreviewRows' => count($previewData),
        ]);
    }

    public function process(Request $request): Response|RedirectResponse
    {
        $relativePath = $request->session()->get(self::SESSION_KEY);
        if (! is_string($relativePath) || ! Storage::disk('local')->exists($relativePath)) {
            return redirect('/c_import_csv/index')->with('error', 'CSV file not found. Please upload again.');
        }

        /** @var AdminUser $user */
        $user = Auth::guard('admin')->user();
        $fullPath = Storage::disk('local')->path($relativePath);

        $result = $this->importService->processImport($fullPath, (string) $user->user_name);

        Storage::disk('local')->delete($relativePath);
        $request->session()->forget(self::SESSION_KEY);

        return Inertia::render('import-csv/result', [
            'aktif' => 'import',
            'result' => $result,
        ]);
    }

    public function downloadTemplate(): StreamedResponse
    {
        return $this->csvExportService->streamTemplate();
    }
}
