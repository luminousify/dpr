<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Services\Operations\MaterialRunnerInventoryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function __construct(
        private readonly MaterialRunnerInventoryService $service,
    ) {}

    public function index(): Response
    {
        return Inertia::render('inventory/index', [
            'aktif' => 'global',
            'products' => $this->service->listAllProducts(),
        ]);
    }

    public function viewDetailProd(int $idProduct): Response
    {
        return Inertia::render('inventory/detail', [
            'aktif' => 'global',
            'mode' => 'production',
            'tanggal' => date('Y-m'),
            ...$this->service->inventoryProductBundle($idProduct, null),
        ]);
    }

    public function totalProdFilter(Request $request): Response
    {
        $idProduct = (int) $request->input('id_product', 0);
        $tahun = is_string($request->input('tahun')) ? $request->input('tahun') : date('Y-m');

        return Inertia::render('inventory/detail', [
            'aktif' => 'global',
            'mode' => 'production',
            'tanggal' => $tahun,
            ...$this->service->inventoryProductBundle($idProduct, $tahun),
        ]);
    }

    public function viewAnalisis(int $idProduct): Response
    {
        return Inertia::render('inventory/detail', [
            'aktif' => 'global',
            'mode' => 'analysis',
            'tanggal' => date('Y-m'),
            ...$this->service->inventoryProductBundle($idProduct, null),
        ]);
    }

    public function totalProdAnalisis(Request $request): Response
    {
        $idProduct = (int) $request->input('id_product', 0);
        $tahun = is_string($request->input('tahun')) ? $request->input('tahun') : date('Y-m');

        return Inertia::render('inventory/detail', [
            'aktif' => 'global',
            'mode' => 'analysis',
            'tanggal' => $tahun,
            ...$this->service->inventoryProductBundle($idProduct, $tahun),
        ]);
    }
}
