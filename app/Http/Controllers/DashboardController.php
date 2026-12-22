<?php

namespace App\Http\Controllers;

use App\Services\Dashboard\DashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    public function index(Request $request): Response
    {
        $tanggal = (string) ($request->input('tanggal') ?: date('Y-m-d'));
        $shift = (string) ($request->input('shift') ?: 'All');

        return Inertia::render('dashboard/index', [
            'aktif' => 'dashboard',
            ...$this->dashboardService->snapshot($tanggal, $shift),
        ]);
    }
}
