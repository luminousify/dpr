<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Services\Operations\MaterialRunnerInventoryService;
use Inertia\Inertia;
use Inertia\Response;

class TransaksiController extends Controller
{
    public function __construct(
        private readonly MaterialRunnerInventoryService $service,
    ) {}

    public function receiving(): Response
    {
        return Inertia::render('transaksi/index', [
            'aktif' => 'transaksi',
            'mode' => 'receiving',
            'title' => 'Receiving Transaksi',
            'products' => $this->service->listAllProducts(),
        ]);
    }

    public function shipping(): Response
    {
        return Inertia::render('transaksi/index', [
            'aktif' => 'transaksi',
            'mode' => 'shipping',
            'title' => 'Shipping Transaksi',
            'products' => $this->service->listAllProducts(),
        ]);
    }
}
