<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\OperatorUser;
use App\Services\Operator\OperatorDprService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class OperatorDprController extends Controller
{
    public function __construct(
        private readonly OperatorDprService $service,
    ) {}

    public function index(): Response
    {
        /** @var OperatorUser $operator */
        $operator = Auth::guard('operator')->user();

        return Inertia::render('operator/list-dpr', [
            'records' => $this->service->listOperatorRecords((string) $operator->nama_operator),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('operator/input-dpr', [
            'kanit' => $this->service->listKanit(),
        ]);
    }

    public function createPwa(): Response
    {
        return Inertia::render('operator/input-dpr-pwa', [
            'kanit' => $this->service->listKanit(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $result = $this->service->submitLegacyDpr($request->all());

        if (! $result['ok']) {
            return redirect('/login_op/input_dpr')->with('gagal', $result['error']);
        }

        return redirect('/c_operator/hasil_input/'.$result['id_production'])
            ->with('success', 'Data berhasil disimpan!');
    }

    public function receipt(string $idProduction): Response
    {
        return Inertia::render('operator/receipt', [
            'idProduction' => $idProduction,
            ...$this->service->getReceiptBundle($idProduction),
        ]);
    }

    public function show(string $idProduction): Response
    {
        return Inertia::render('operator/view-dpr', [
            'idProduction' => $idProduction,
            ...$this->service->getReceiptBundle($idProduction),
        ]);
    }
}
