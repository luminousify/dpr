<?php

namespace App\Services\Operations;

use App\Repositories\OperationsRepository;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class ProductionPlanService
{
    public function __construct(
        private readonly OperationsRepository $repository,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function listByDate(string $tanggal): array
    {
        return $this->repository->listProductionPlans($tanggal);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findForEdit(string $table, string $pkCol, int|string $id): ?array
    {
        if ($table !== 'prod_plan_harian' || $pkCol !== 'id') {
            return null;
        }

        return $this->repository->findAllowlistedRow($table, $pkCol, $id);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function store(string $table, array $input): bool
    {
        if ($table !== 'prod_plan_harian') {
            return false;
        }

        $rawUsers = isset($input['user']) && is_array($input['user']) ? $input['user'] : [$input];
        $rows = [];
        foreach ($rawUsers as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $filtered = OperationsAllowlist::filterWritable('prod_plan_harian', $entry);
            if ($filtered !== []) {
                $rows[] = $filtered;
            }
        }

        $this->repository->insertAllowlistedBatch('prod_plan_harian', $rows);

        return true;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function update(string $table, string $pkCol, int|string $id, array $input): bool
    {
        if ($table !== 'prod_plan_harian' || $pkCol !== 'id') {
            return false;
        }

        $payload = isset($input['user']) && is_array($input['user']) && is_array($input['user'][0] ?? null)
            ? $input['user'][0]
            : $input;

        $filtered = OperationsAllowlist::filterWritable('prod_plan_harian', $payload);
        if ($filtered !== []) {
            $this->repository->updateAllowlistedRow('prod_plan_harian', 'id', $id, $filtered);
        }

        return true;
    }

    public function delete(string $table, string $pkCol, int|string $id): bool
    {
        if ($table !== 'prod_plan_harian' || $pkCol !== 'id') {
            return false;
        }

        $this->repository->deleteAllowlistedRow('prod_plan_harian', 'id', $id);

        return true;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function autocompleteProduct(string $term): array
    {
        $rows = $this->repository->searchProductsForPlan($term);
        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'label' => $row['kode_product'] ?? '',
                'kode_product' => $row['kode_product'] ?? '',
                'nama_product' => $row['nama_product'] ?? '',
                'nama_product_release' => $row['nama_product_release'] ?? '',
                'cyt_mc' => $row['cyt_mc'] ?? '',
            ];
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function autocompleteMachine(string $term): array
    {
        $rows = $this->repository->searchMachines($term);
        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'label' => $row['no_mesin'] ?? '',
                'no_mesin' => $row['no_mesin'] ?? '',
                'tonnase' => $row['tonnase'] ?? '',
            ];
        }

        return $out;
    }

    /**
     * Imports Production Plan workbook (.xls / .xlsx) using PhpSpreadsheet.
     * Supports both legacy row-4 format (import_excel) and row-10 format (import_excel_coba).
     */
    public function importWorkbook(
        string $filePath,
        int $startRow,
        string $defaultDivisi,
        ?string $overrideDeleteDate = null,
    ): int {
        $spreadsheet = IOFactory::load($filePath);
        $rows = [];
        /** @var array<string, bool> $datesToReplace */
        $datesToReplace = [];

        if ($overrideDeleteDate !== null && $overrideDeleteDate !== '') {
            $datesToReplace[$overrideDeleteDate] = true;
        }

        foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
            $highestRow = $sheet->getHighestRow();
            for ($r = $startRow; $r <= $highestRow; $r++) {
                if ($startRow === 4) {
                    $rawDate = $sheet->getCell("A{$r}")->getValue();
                    $kode = $sheet->getCell("B{$r}")->getValue();
                    $nama = $sheet->getCell("C{$r}")->getValue();
                    $material = $sheet->getCell("D{$r}")->getValue();
                    $qty = $sheet->getCell("E{$r}")->getValue();
                    $noMesin = $sheet->getCell("F{$r}")->getValue();
                    $tonnase = $sheet->getCell("G{$r}")->getValue();
                    $ctMesin = $sheet->getCell("H{$r}")->getValue();
                    $jam = $this->formatExcelTime($sheet->getCell("I{$r}")->getValue());
                    $target = $this->formatExcelTime($sheet->getCell("J{$r}")->getValue());
                    $group = is_scalar($sheet->getCell("K{$r}")->getValue()) ? (string) $sheet->getCell("K{$r}")->getValue() : '';
                    $divisi = is_scalar($sheet->getCell("L{$r}")->getValue()) ? (string) $sheet->getCell("L{$r}")->getValue() : $defaultDivisi;
                } else {
                    $rawDate = $sheet->getCell("B{$r}")->getValue();
                    $kode = $sheet->getCell("C{$r}")->getValue();
                    $nama = $sheet->getCell("E{$r}")->getValue();
                    $material = $sheet->getCell("F{$r}")->getValue();
                    $qty = $sheet->getCell("G{$r}")->getValue();
                    $noMesin = $sheet->getCell("H{$r}")->getValue();
                    $tonnase = $sheet->getCell("I{$r}")->getValue();
                    $ctMesin = $sheet->getCell("J{$r}")->getValue();
                    $jam = $this->formatExcelTime($sheet->getCell("K{$r}")->getValue());
                    $target = $this->formatExcelTime($sheet->getCell("L{$r}")->getValue());
                    $group = '';
                    $divisi = $defaultDivisi;
                }

                if ($kode === null || trim((string) $kode) === '') {
                    continue;
                }

                $tanggal = $this->formatExcelDate($rawDate);
                if ($tanggal !== null) {
                    $datesToReplace[$tanggal] = true;
                }

                $rows[] = [
                    'tanggal' => $tanggal,
                    'kode_produk' => is_scalar($kode) ? trim((string) $kode) : '',
                    'nama_produk' => is_scalar($nama) ? trim((string) $nama) : '',
                    'material_name' => is_scalar($material) ? trim((string) $material) : '',
                    'prod_qty' => is_scalar($qty) ? (string) $qty : '',
                    'no_mesin' => is_scalar($noMesin) ? (string) $noMesin : '',
                    'tonnase' => is_scalar($tonnase) ? (string) $tonnase : '',
                    'ct_mesin' => is_scalar($ctMesin) ? (string) $ctMesin : '',
                    'jam' => $jam,
                    'target' => $target,
                    'group' => $group,
                    'divisi' => $divisi,
                ];
            }
        }

        $this->repository->replaceProductionPlansForDates(array_keys($datesToReplace), $rows);

        return count($rows);
    }

    private function formatExcelDate(mixed $raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_numeric($raw)) {
            $ts = ExcelDate::excelToTimestamp((float) $raw);

            return date('Y-m-d', $ts);
        }

        if (is_scalar($raw)) {
            $ts = strtotime(trim((string) $raw));
            if ($ts !== false) {
                return date('Y-m-d', $ts);
            }
        }

        return null;
    }

    private function formatExcelTime(mixed $raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_numeric($raw)) {
            return NumberFormat::toFormattedString((float) $raw, 'hh:mm:ss');
        }

        return is_scalar($raw) ? trim((string) $raw) : null;
    }
}
