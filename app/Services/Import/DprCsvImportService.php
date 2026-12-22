<?php

namespace App\Services\Import;

use App\Repositories\DprRepository;
use App\Repositories\OperatorRepository;
use RuntimeException;
use Throwable;

/**
 * CSV preview and transactional importer for DPR records.
 *
 * Fixes both legacy CI3 M_import_csv defects:
 * 1. Parses $ct_mc_aktual BEFORE reverse-calculating cavity from W H / nwt_mp.
 * 2. Returns and passes $id_bom into release-row creation so t_production_op_release is populated.
 */
class DprCsvImportService
{
    /** @var list<string> */
    private const LT_COLUMNS = [
        'LT-Adjust Parameter', 'LT-Pre Heating Material', 'LT-Cleaning Hopper & Barrel',
        'LT-Set Up Mold', 'LT-Set Up Parameter Machine', 'LT-IPQC Inspection',
        'LT-No Packing', 'LT-No Material', 'LT-Material Problem', 'LT-No Operator',
        'LT-Daily Checklist', 'LT-Overhoule Mold', 'LT-Mold Problem', 'LT-Trial',
        'LT-Machine', 'LT-Hopper Dryer', 'LT-Robot', 'LT-MTC', 'LT-Cooling Tower',
        'LT-Compressor', 'LT-Listrik', 'LT-QC Lolos', 'Set Up Awal', 'Trial',
    ];

    /** @var array<string, string> */
    private const DEFECT_CATEGORIES = [
        'Bending' => 'Process', 'Berawan' => 'Process', 'Blackdot' => 'Appearance',
        'Broken' => 'Process', 'Crack' => 'Process', 'Dent' => 'Appearance',
        'Dirty' => 'Appearance', 'Discolour' => 'Appearance', 'Ejector Mark' => 'Process',
        'Flash' => 'Process', 'Flow Gate' => 'Process', 'Flow Mark' => 'Process',
        'Foreign Material' => 'Material', 'Gas Burn' => 'Process', 'Gas Mark' => 'Process',
        'Gate Bolong' => 'Process', 'Gate Long' => 'Process', 'Hangus' => 'Process',
        'Hike' => 'Process', 'Oil' => 'Material', 'Oversize' => 'Dimension',
        'Pin Plong' => 'Process', 'Pin Seret' => 'Process', 'Scratch' => 'Appearance',
        'Settingan' => 'Process', 'Short Shoot' => 'Process', 'Silver' => 'Appearance',
        'Sink Mark' => 'Appearance', 'Undercut' => 'Process', 'Undersize' => 'Dimension',
        'Void' => 'Process', 'Waving' => 'Appearance', 'Weld Line' => 'Process',
        'White Dot' => 'Appearance', 'White Mark' => 'Appearance', 'Start Up' => 'Process',
    ];

    /** @var array<string, string> */
    private const LT_CATEGORIES = [
        'Adjust Parameter' => 'Setting', 'Pre Heating Material' => 'Material',
        'Cleaning Hopper & Barrel' => 'Maintenance', 'Set Up Mold' => 'Setting',
        'Set Up Parameter Machine' => 'Setting', 'IPQC Inspection' => 'Quality',
        'No Packing' => 'Material', 'No Material' => 'Material', 'Material Problem' => 'Material',
        'No Operator' => 'Manpower', 'Daily Checklist' => 'Maintenance',
        'Overhoule Mold' => 'Maintenance', 'Mold Problem' => 'Machine', 'Trial' => 'Setting',
        'Machine' => 'Machine', 'Hopper Dryer' => 'Machine', 'Robot' => 'Machine',
        'MTC' => 'Maintenance', 'Cooling Tower' => 'Machine', 'Compressor' => 'Machine',
        'Listrik' => 'Utility', 'QC Lolos' => 'Quality', 'Set Up Awal' => 'Setting',
    ];

    public function __construct(
        private readonly DprRepository $dprRepository,
        private readonly OperatorRepository $operatorRepository,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function previewCsv(string $csvPath, int $limit = 10): array
    {
        $rows = [];
        $handle = fopen($csvPath, 'r');
        if ($handle === false) {
            return [];
        }

        try {
            $headers = $this->readHeaders($handle);
            if ($headers === []) {
                return [];
            }

            while (($line = fgetcsv($handle)) !== false && count($rows) < $limit) {
                if (count($line) !== count($headers)) {
                    continue;
                }

                /** @var array<string, mixed> $row */
                $row = array_combine($headers, $line);

                if (isset($row['OK'])) {
                    $row['OK'] = (int) IndonesianDecimalParser::parse($row['OK']);
                }
                if (isset($row['Total Defect'])) {
                    $row['Total Defect'] = (int) IndonesianDecimalParser::parse($row['Total Defect']);
                }
                if (isset($row['Target Qty'])) {
                    $row['Target Qty'] = (int) IndonesianDecimalParser::parse($row['Target Qty']);
                }
                if (isset($row['W H'])) {
                    $row['W H'] = IndonesianDecimalParser::parse($row['W H']);
                }
                if (isset($row['O T'])) {
                    $row['O T'] = IndonesianDecimalParser::parse($row['O T']);
                }

                $rows[] = $row;
            }
        } finally {
            fclose($handle);
        }

        return $rows;
    }

    /**
     * @return array{success: int, failed: int, errors: list<string>, warnings: list<string>, total_rows: int}
     */
    public function processImport(string $csvPath, string $picUserName): array
    {
        $result = [
            'success' => 0,
            'failed' => 0,
            'errors' => [],
            'warnings' => [],
            'total_rows' => 0,
        ];

        $handle = fopen($csvPath, 'r');
        if ($handle === false) {
            $result['errors'][] = 'Unable to open uploaded CSV file.';

            return $result;
        }

        try {
            $headers = $this->readHeaders($handle);
            if ($headers === []) {
                $result['errors'][] = 'CSV file has no header row.';

                return $result;
            }

            $rowNumber = 1;
            while (($line = fgetcsv($handle)) !== false) {
                $rowNumber++;
                $result['total_rows']++;

                if (count($line) !== count($headers)) {
                    $result['errors'][] = "Row {$rowNumber}: Column count mismatch";
                    $result['failed']++;

                    continue;
                }

                /** @var array<string, string> $row */
                $row = array_combine($headers, $line);

                $warning = NgConsistencyValidator::checkRow($row, $rowNumber);
                if ($warning !== null) {
                    $result['warnings'][] = $warning;
                }

                try {
                    $this->importRow($row, $picUserName);
                    $result['success']++;
                } catch (Throwable $e) {
                    $result['errors'][] = "Row {$rowNumber}: ".$e->getMessage();
                    $result['failed']++;
                }
            }
        } finally {
            fclose($handle);
        }

        return $result;
    }

    /**
     * @param  array<string, string>  $row
     */
    private function importRow(array $row, string $picUserName): void
    {
        $productCode = trim($row['Product ID'] ?? '');
        $idBom = $this->dprRepository->findBomIdByProductCode($productCode);
        if ($idBom === null) {
            throw new RuntimeException("Product ID '{$productCode}' not found in select_bom table");
        }

        $tanggal = trim($row['Tanggal'] ?? date('Y-m-d'));
        $mesinRaw = trim($row['Mesin'] ?? '0');
        $mesinPad = str_pad($mesinRaw, 2, '0', STR_PAD_LEFT);
        $shift = trim($row['Shift'] ?? '1');
        $lotGlobal = substr($tanggal, 2, 2).substr($tanggal, 5, 2).substr($tanggal, 8, 2).$mesinPad.$shift;

        $idProduction = substr($tanggal, 2, 2).substr($tanggal, 5, 2).substr($tanggal, 8, 2).date('His').$idBom;
        if ($this->operatorRepository->idProductionExists($idProduction)) {
            $idProduction .= random_int(100, 999);
        }

        $nwtMp = trim($row['Shift Hr'] ?? '') !== '' ? IndonesianDecimalParser::parse($row['Shift Hr']) : 8.0;
        $otMp = trim($row['O T'] ?? '') !== '' ? IndonesianDecimalParser::parse($row['O T']) : 0.0;
        $qtyOk = (int) IndonesianDecimalParser::parse($row['OK'] ?? 0);
        $qtyNg = (int) IndonesianDecimalParser::parse($row['Total Defect'] ?? 0);

        // Fix CI3 bug: parse $ctMcAktual BEFORE reverse cavity calculation!
        $ctMcAktual = trim($row['CT Actual'] ?? '') !== '' ? IndonesianDecimalParser::parse($row['CT Actual']) : 0.0;

        $cavity = 1;
        if ($qtyOk > 0 && $ctMcAktual > 0 && $nwtMp > 0) {
            $calculatedCavity = ($qtyOk * $ctMcAktual) / ($nwtMp * 3600.0);
            $cavity = max(1, (int) round($calculatedCavity));
        }

        $productionTime = trim($row['W H'] ?? '') !== '' ? IndonesianDecimalParser::parse($row['W H']) : 8.0;
        $runner = trim($row['Runner'] ?? '') !== '' ? IndonesianDecimalParser::parse($row['Runner']) : 0.0;

        $productionRow = [
            'id_production' => $idProduction,
            'id_bom' => $idBom,
            'tanggal' => $tanggal,
            'shift' => (int) $shift,
            'operator' => trim($row['Operator'] ?? ''),
            'kanit' => trim($row['Kanit'] ?? ''),
            'group' => trim($row['Group Shift'] ?? ''),
            'mesin' => (int) $mesinRaw,
            'proses' => '',
            'customer' => trim($row['Customer'] ?? ''),
            'nwt_mp' => $nwtMp,
            'ot_mp' => $otMp,
            'lot_global' => $lotGlobal,
            'pic' => $picUserName !== '' ? $picUserName : 'import',
            'tanggal_input' => date('Y-m-d H:i:s'),
            'ct_mc' => trim($row['CT Std'] ?? '') !== '' ? IndonesianDecimalParser::parse($row['CT Std']) : 0.0,
            'ct_mp' => 0,
            'ct_mc_aktual' => $ctMcAktual,
            'ct_mp_aktual' => 0,
            'target_mc' => trim($row['Target Qty'] ?? '') !== '' ? (int) IndonesianDecimalParser::parse($row['Target Qty']) : 0,
            'target' => 0,
            'qty_ok' => $qtyOk,
            'qty_ng' => $qtyNg,
            'qty_lt' => trim($row['Total LT'] ?? '') !== '' ? IndonesianDecimalParser::parse($row['Total LT']) : 0.0,
            'runner' => $runner,
            'loss_purge' => trim($row['Loss Purging Matl'] ?? '') !== '' ? IndonesianDecimalParser::parse($row['Loss Purging Matl']) : 0.0,
            'cavity' => $cavity,
            'cavity2' => $cavity,
            'tooling' => trim($row['Tool'] ?? '') !== '' ? (int) $row['Tool'] : 0,
            'nett_prod' => trim($row['N-Prod'] ?? '') !== '' ? IndonesianDecimalParser::parse($row['N-Prod']) : 0.0,
            'gross_prod' => trim($row['G-Prod'] ?? '') !== '' ? IndonesianDecimalParser::parse($row['G-Prod']) : 0.0,
            'production_time' => round($productionTime, 2),
            'lot_material_no' => trim($row['Matl Lot No'] ?? ''),
            'keterangan' => trim($row['Keterangan'] ?? ''),
            'cek_kanit' => trim($row['Verif. Kanit'] ?? '') === 'V' ? 1 : null,
            'cek_kasi' => trim($row['Verif. Kasi'] ?? '') === 'V' ? 1 : null,
            'pic_kasi' => '',
        ];

        $dlRows = [];
        foreach (NgConsistencyValidator::NG_COLUMNS as $col) {
            $raw = trim($row[$col] ?? '');
            if ($raw === '') {
                continue;
            }
            $qty = (int) IndonesianDecimalParser::parse($raw);
            if ($qty > 0) {
                $nama = str_replace('NG-', '', $col);
                $dlRows[] = [
                    'id_production' => $idProduction,
                    'nama' => $nama,
                    'kategori' => self::DEFECT_CATEGORIES[$nama] ?? 'Other',
                    'type' => 'NG',
                    'satuan' => 'Pcs',
                    'qty' => $qty,
                ];
            }
        }

        foreach (self::LT_COLUMNS as $col) {
            $raw = trim($row[$col] ?? '');
            if ($raw === '') {
                continue;
            }
            $qtyVal = IndonesianDecimalParser::parse($raw);
            if ($qtyVal > 0) {
                $nama = str_replace('LT-', '', $col);
                $dlRows[] = [
                    'id_production' => $idProduction,
                    'nama' => $nama,
                    'kategori' => self::LT_CATEGORIES[$nama] ?? 'Other',
                    'type' => 'LT',
                    'satuan' => 'Jam',
                    'qty' => $qtyVal,
                ];
            }
        }

        $ctRows = [];
        $cuttingToolsStr = trim($row['Cutting Tool'] ?? '');
        if ($cuttingToolsStr !== '') {
            foreach (explode(',', $cuttingToolsStr) as $toolCode) {
                $toolCode = trim($toolCode);
                if ($toolCode === '') {
                    continue;
                }
                $toolId = $this->dprRepository->findCuttingToolIdByCode($toolCode);
                if ($toolId !== null) {
                    $ctRows[] = [
                        'id_production' => $idProduction,
                        'cutting_tools_id' => $toolId,
                    ];
                }
            }
        }

        // Fix CI3 bug: pass resolved $idBom when building release row!
        $releaseRow = null;
        $idProduct = $this->dprRepository->findProductIdByCode($productCode);
        if ($idProduct !== null && ($qtyOk > 0 || $runner > 0)) {
            $releaseRow = [
                'id_production' => $idProduction,
                'id_bom' => $idBom,
                'id_product' => $idProduct,
                'qty' => $qtyOk,
                'runner' => $runner,
            ];
        }

        $this->dprRepository->insertImportedProductionBundle(
            $productionRow,
            $dlRows,
            $ctRows,
            $releaseRow,
        );
    }

    /**
     * @param  resource  $handle
     * @return list<string>
     */
    private function readHeaders($handle): array
    {
        $raw = fgetcsv($handle);
        if ($raw === false) {
            return [];
        }

        $headers = [];
        foreach ($raw as $idx => $cell) {
            $value = is_string($cell) ? $cell : '';
            if ($idx === 0) {
                $value = ltrim($value, "\xEF\xBB\xBF");
            }
            $headers[] = trim($value);
        }

        return $headers;
    }
}
