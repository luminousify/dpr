<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Services\Master\MasterCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MasterBomController extends Controller
{
    public function __construct(
        private readonly MasterCatalogService $catalog,
    ) {}

    public function index(): Response
    {
        return Inertia::render('master/bom/index', [
            'aktif' => 'master',
            'boms' => $this->catalog->listBoms(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('master/bom/form', [
            'aktif' => 'master',
            'action' => 'Add',
            'bom' => null,
            'nextBomId' => $this->catalog->nextBomId(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $boms = $request->input('user', []);
        $details = $request->input('user_detail', []);

        $this->catalog->createBom(
            is_array($boms) ? $boms : [],
            is_array($details) ? $details : [],
        );

        return redirect('/c_new/master_bom')->with('success', 'Data Berhasil Di Simpan!');
    }

    public function edit(int $idBom): Response
    {
        return Inertia::render('master/bom/form', [
            'aktif' => 'master',
            'action' => 'Edit',
            'bom' => $this->catalog->getBom($idBom),
            'nextBomId' => $idBom,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $idBom = (int) $request->input('id_bom');
        $releaseRaw = $request->input('id_product_release');

        $this->catalog->updateBom($idBom, [
            'id_product' => $request->input('id_product'),
            'nama_bom' => $request->input('nama_bom'),
            'cyt_mc_bom' => $request->input('cyt_mc_bom'),
        ], is_numeric($releaseRaw) ? (int) $releaseRaw : null);

        return redirect('/c_new/master_bom')->with('success', 'Data Berhasil Di Update!');
    }

    public function destroy(int $idBom): RedirectResponse
    {
        $this->catalog->deleteBom($idBom);

        return redirect('/c_new/master_bom')->with('success', 'Data berhasil dihapus!');
    }

    public function productReleaseLookup(Request $request): JsonResponse
    {
        return response()->json(
            $this->catalog->searchProductRelease((string) $request->input('searchTerm', '')),
        );
    }

    public function maxBom(): JsonResponse
    {
        return response()->json([$this->catalog->nextBomId()]);
    }

    public function checkDuplicate(Request $request): JsonResponse
    {
        $idProduct = $request->input('id_product');
        if (! is_numeric($idProduct)) {
            return response()->json(['exists' => false, 'message' => '']);
        }

        $excludeRaw = $request->input('exclude_id');
        $excludeId = is_numeric($excludeRaw) ? (int) $excludeRaw : null;
        $exists = $this->catalog->checkDuplicateBomByProduct((int) $idProduct, $excludeId);

        return response()->json([
            'exists' => $exists,
            'message' => $exists ? 'BOM already exists for this product!' : '',
        ]);
    }

    public function updateDiscontinue(Request $request): JsonResponse
    {
        $idBom = $request->input('id_bom');
        $discontinue = $request->input('discontinue');

        if (! is_numeric($idBom) || ! in_array($discontinue, [0, 1, '0', '1'], true)) {
            return response()->json(['success' => false, 'message' => 'Invalid input.']);
        }

        return response()->json([
            'success' => $this->catalog->updateBomDiscontinue((int) $idBom, (int) $discontinue),
        ]);
    }
}
