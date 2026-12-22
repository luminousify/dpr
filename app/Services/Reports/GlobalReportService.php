<?php

namespace App\Services\Reports;

use App\Repositories\ReportRepository;

class GlobalReportService
{
    public function __construct(
        private readonly ReportRepository $repository,
        private readonly LosstimeTargetService $targetService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function productivityOverview(int $year, int $month): array
    {
        return [
            'tahun' => $year,
            'bulan' => $month,
            'monthly' => $this->repository->productivityMonthly($year),
            'worstNett' => $this->repository->worstGrossNett($year, $month, 'nett_prod'),
            'worstGross' => $this->repository->worstGrossNett($year, $month, 'gross_prod'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function productivityQuartal(int $year): array
    {
        return [
            'tahun' => $year,
            'q1' => $this->repository->productivityQuartal($year, 1),
            'q2' => $this->repository->productivityQuartal($year, 2),
            'q3' => $this->repository->productivityQuartal($year, 3),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function annualProductivity(): array
    {
        return $this->repository->annualProductivity();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function productivityDetail(int $year): array
    {
        return $this->repository->productivityDetailByYear($year);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function productivityByPartMonth(int $year, int $month): array
    {
        return $this->repository->productivityByPartByMonth($year, $month);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function productivityByPartMachineMonth(int $year, int $month): array
    {
        return $this->repository->productivityByPartMachineMonth($year, $month);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function summaryProdByPart(int $year, int $month): array
    {
        return $this->repository->summaryProdByPart($year, $month);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function detailByPart(string $kodeProduct, int $month, int $year): array
    {
        return $this->repository->detailByPartAndMonth($kodeProduct, $month, $year);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function sevenData(int $year, int $month): array
    {
        return $this->repository->sevenData($year, $month);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function productionPpm(int $year): array
    {
        return $this->repository->productionPpmByYear($year);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function ppmDetail(int $year): array
    {
        return $this->repository->ppmDetail($year);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function worstDefectByPpm(int $year, int $month): array
    {
        return $this->repository->worstDefectByPpm($year, $month);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function machineEfficiency(int $year): array
    {
        return $this->repository->machineEfficiency($year);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function defectSummary(int $year, int $month): array
    {
        return $this->repository->defectSummary($year, $month);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function defectByCategory(string $kategori, int $month, int $year): array
    {
        return $this->repository->defectDetailByCategory(rawurldecode($kategori), $month, $year);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function defectByProduct(string $kodeProduct, int $year, ?int $month): array
    {
        return $this->repository->defectDetailByProduct(rawurldecode($kodeProduct), $year, $month);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function defectByName(string $nama, int $month, int $year): array
    {
        return $this->repository->defectDetailByName(rawurldecode($nama), $month, $year);
    }

    /**
     * @return array<string, mixed>
     */
    public function losstimeOverview(int $year, int $month): array
    {
        return [
            'tahun' => $year,
            'bulan' => $month,
            'rows' => $this->repository->losstimeSummary($year, $month),
            'targets' => $this->targetService->listByPeriod($year, $month),
            'monthlyTargetSums' => $this->targetService->sumByEachMonth($year),
            'monthStatus' => $this->targetService->getMonthStatus($year, $month),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function losstimeDetail(
        ?string $kategori,
        ?string $kodeProduct,
        ?string $nama,
        int $month,
        int $year,
    ): array {
        return $this->repository->losstimeDetail(
            $kategori !== null ? rawurldecode($kategori) : null,
            $kodeProduct !== null ? rawurldecode($kodeProduct) : null,
            $nama !== null ? rawurldecode($nama) : null,
            $month,
            $year,
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function kanitPerformance(string $dari, string $sampai): array
    {
        return $this->repository->kanitPerformance($dari, $sampai);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function kanitDetailDl(string $dari, string $sampai, string $kanit, string $type): array
    {
        return $this->repository->kanitDetailDl($dari, $sampai, rawurldecode($kanit), $type);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function accountingSummary(int $year, int $month): array
    {
        return $this->repository->accountingSummary($year, $month);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function qtyByCustomer(int $year, ?int $month): array
    {
        return $this->repository->qtyByCustomer($year, $month);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function cycleTimeSummary(int $year, int $month): array
    {
        return $this->repository->cycleTimeSummary($year, $month);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function cuttingToolReport(string $dari, string $sampai): array
    {
        return $this->repository->cuttingToolReport($dari, $sampai);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function dailyOkReport(int $year, int $month): array
    {
        return $this->repository->dailyOkReport($year, $month);
    }

    /**
     * @return array<string, mixed>
     */
    public function productMonthly(int $year, int $month, ?string $customer): array
    {
        return [
            'tahun' => $year,
            'bulan' => $month,
            'selectedCustomer' => $customer ?? '',
            'customers' => $this->repository->listCustomers(),
            'summary' => $this->repository->productMonthlySummary($year, $month, $customer),
            'ngDetail' => $this->repository->productMonthlyNgDetail($year, $month, $customer),
        ];
    }
}
