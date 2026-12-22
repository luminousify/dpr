<?php

namespace App\Services\Operations;

use App\Repositories\DprRepository;
use App\Repositories\OperationsRepository;

class MachineService
{
    public const SHIFT_1_START_HOUR = 7;

    public const SHIFT_2_START_HOUR = 15;

    public const SHIFT_3_START_HOUR = 23;

    public function __construct(
        private readonly OperationsRepository $operationsRepository,
        private readonly DprRepository $dprRepository,
    ) {}

    public function defaultShift(?int $hour = null): string
    {
        $h = $hour ?? (int) date('H');
        if ($h >= self::SHIFT_1_START_HOUR && $h < self::SHIFT_2_START_HOUR) {
            return '1';
        }
        if ($h >= self::SHIFT_2_START_HOUR && $h < self::SHIFT_3_START_HOUR) {
            return '2';
        }

        return '3';
    }

    /**
     * @return array<string, mixed>
     */
    public function indexBundle(string $dari, string $sampai, string $line): array
    {
        $year = (int) substr($sampai, 0, 4);
        $month = (int) substr($sampai, 5, 2);

        return [
            'shift1' => $this->operationsRepository->listOperasiMesin($dari, $sampai, 1, $line),
            'shift2' => $this->operationsRepository->listOperasiMesin($dari, $sampai, 2, $line),
            'shift3' => $this->operationsRepository->listOperasiMesin($dari, $sampai, 3, $line),
            'rekap' => $this->operationsRepository->listMachineUseSummary($year, $month),
            'totalMp' => $this->operationsRepository->listTotalMp($year, $month),
            'kanit' => $this->dprRepository->listOperatorsByRole('kanit'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function machineUseOverview(int $year, int $month): array
    {
        return [
            'tahun' => $year,
            'bulan' => $month,
            'rekap' => $this->operationsRepository->listMachineUseSummary($year, $month),
            'totalMp' => $this->operationsRepository->listTotalMp($year, $month),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function layarOverview(string $tanggal, string $shift): array
    {
        $rows = $this->operationsRepository->listLayarMonitoring($tanggal, $shift);
        $running = 0;
        $idle = 0;
        foreach ($rows as $row) {
            if ((int) ($row['running'] ?? 0) === 1) {
                $running++;
            } else {
                $idle++;
            }
        }

        return [
            'tanggal' => $tanggal,
            'shift' => $shift,
            'rows' => $rows,
            'totalRunning' => $running,
            'totalIdle' => $idle,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function layarDetail(string $tanggal, string $noMesin): array
    {
        return $this->operationsRepository->listLayarDetail($tanggal, $noMesin);
    }

    /**
     * @return array<string, mixed>
     */
    public function addNewFormData(string $divisi, ?string $line): array
    {
        return [
            'machines' => $this->operationsRepository->listActiveMachines($divisi, $line),
            'kanit' => $this->dprRepository->listOperatorsByRole('kanit'),
            'line' => $line ?? 'All',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function copyFormData(string $tanggal, string $group, string $line, string $divisi): array
    {
        return [
            'rows' => $this->operationsRepository->listMachineUseToCopy($tanggal, $group, $line, $divisi),
            'kanit' => $this->dprRepository->listOperatorsByRole('kanit'),
            'tanggal' => $tanggal,
            'group' => $group,
            'line' => $line,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findMachineUse(int $id): ?array
    {
        return $this->operationsRepository->findMachineUseById($id);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function storeMachineUse(array $input): void
    {
        $rawUsers = isset($input['user']) && is_array($input['user']) ? $input['user'] : [$input];
        $rows = [];
        foreach ($rawUsers as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $filtered = OperationsAllowlist::filterWritable('machine_use', $entry);
            if ($filtered !== []) {
                $filtered['send'] = $filtered['send'] ?? '0';
                $rows[] = $filtered;
            }
        }

        $this->operationsRepository->insertMachineUseBatch($rows);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateMachineUse(int $id, array $input): void
    {
        $filtered = OperationsAllowlist::filterWritable('machine_use', $input);
        if ($filtered !== []) {
            $this->operationsRepository->updateMachineUse($id, $filtered);
        }
    }

    /**
     * Preserves CI3 current-year guard on total_mp inserts.
     *
     * @param  array<string, mixed>  $input
     * @return array{ok: bool, error?: string}
     */
    public function storeTotalMp(array $input): array
    {
        $rawUsers = isset($input['user']) && is_array($input['user']) ? $input['user'] : [$input];
        $firstDate = '';
        if (isset($rawUsers[0]) && is_array($rawUsers[0]) && is_scalar($rawUsers[0]['tanggal'] ?? null)) {
            $firstDate = (string) $rawUsers[0]['tanggal'];
        }

        $currentYear = (int) date('Y');
        $ts = strtotime($firstDate);
        $inputYear = $ts !== false ? (int) date('Y', $ts) : 0;

        if ($inputYear < $currentYear) {
            return ['ok' => false, 'error' => "Tanggal must be {$currentYear} or newer"];
        }

        $rows = [];
        foreach ($rawUsers as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $filtered = OperationsAllowlist::filterWritable('total_mp', $entry);
            if ($filtered !== []) {
                $rows[] = $filtered;
            }
        }

        $this->operationsRepository->insertTotalMpBatch($rows);

        return ['ok' => true];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateTotalMp(int $id, array $input): void
    {
        $data = OperationsAllowlist::filterWritable('total_mp', [
            'tanggal' => $input['tanggal'] ?? null,
            'shift' => $input['shift'] ?? null,
            'line' => $input['line'] ?? null,
            'total' => $input['total'] ?? null,
            'total_tidak_hadir' => $input['total_tidak_hadir'] ?? null,
            'sisa_mp_hadir' => $input['sisa_mp'] ?? ($input['sisa_mp_hadir'] ?? null),
            'keterangan' => $input['keterangan'] ?? null,
            'keterangan_sisa' => $input['keterangan_sisa'] ?? null,
        ]);

        $filtered = array_filter($data, static fn (mixed $v): bool => $v !== null);
        if ($filtered !== []) {
            $this->operationsRepository->updateTotalMp($id, $filtered);
        }
    }

    public function deleteMachineUse(int $id): void
    {
        $this->operationsRepository->deleteMachineUse($id);
    }

    public function deleteTotalMp(int $id): void
    {
        $this->operationsRepository->deleteTotalMp($id);
    }

    public function deleteAllowlisted(string $table, string $pkCol, int|string $id): bool
    {
        if (! OperationsAllowlist::isAllowedMachineDelete($table, $pkCol)) {
            return false;
        }

        $this->operationsRepository->deleteAllowlistedRow($table, $pkCol, $id);

        return true;
    }

    public function checkDataExists(?string $tanggal, ?string $shift, ?string $line): int
    {
        return $this->operationsRepository->countMachineUseCheck($tanggal, $shift, $line);
    }

    /**
     * Fixed CI3 getTonaseMachine helper returning clean [{id, text}] list.
     *
     * @return list<array{id: string, text: string}>
     */
    public function searchTonaseOptions(string $term): array
    {
        $rows = $this->operationsRepository->searchTonaseMachines($term);
        $out = [];
        foreach ($rows as $row) {
            $ton = is_scalar($row['tonnase'] ?? null) ? (string) $row['tonnase'] : '';
            if ($ton === '') {
                continue;
            }
            $out[] = ['id' => $ton, 'text' => $ton];
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function autocompleteMachineTonase(string $term): array
    {
        $rows = $this->operationsRepository->searchMachines($term);
        $out = [];
        foreach ($rows as $row) {
            $id = is_scalar($row['id_no_mesin'] ?? null) ? (string) $row['id_no_mesin'] : '';
            $no = is_scalar($row['no_mesin'] ?? null) ? (string) $row['no_mesin'] : '';
            $ton = is_scalar($row['tonnase'] ?? null) ? (string) $row['tonnase'] : '';
            $out[] = [
                'label' => "{$id} ( {$no} )",
                'kp_pr' => "{$no} ( {$ton} )",
                'no_mesin' => $no,
                'tonnase' => $ton,
            ];
        }

        return $out;
    }
}
