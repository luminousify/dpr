<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Services\Master\MasterCatalogService;
use App\Services\Master\MasterCrudService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class MasterProductController extends Controller
{
    public function __construct(
        private readonly MasterCatalogService $catalog,
        private readonly MasterCrudService $crud,
    ) {}

    public function index(Request $request): Response
    {
        $keyword = (string) $request->input('keyword', '');
        /** @var AdminUser|null $admin */
        $admin = Auth::guard('admin')->user();
        $divisi = $admin !== null ? (string) $admin->divisi : '';

        return Inertia::render('master/products/index', [
            'aktif' => 'master',
            'keyword' => $keyword,
            'products' => $this->catalog->listProducts($divisi, $keyword !== '' ? $keyword : null),
        ]);
    }

    public function form(?string $table = null, ?string $where = null, ?string $id = null): Response
    {
        $record = null;
        if ($id !== null && $table !== null && $where !== null) {
            try {
                $record = $this->crud->findRecord('c_new', $table, $where, $id);
            } catch (InvalidArgumentException) {
                abort(403);
            }
        }

        return Inertia::render('master/products/form', [
            'aktif' => 'master',
            'action' => $record === null ? 'Add' : 'Edit',
            'product' => $record,
        ]);
    }

    public function edit(int $idProduct): Response
    {
        return Inertia::render('master/products/form', [
            'aktif' => 'master',
            'action' => 'Edit',
            'product' => $this->catalog->getProduct($idProduct),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $idProduct = (int) $request->input('id_product');
        $this->catalog->updateProduct($idProduct, $request->all());

        return redirect('/c_new/master_product')->with('success', 'Data Berhasil Di Update!');
    }

    public function destroy(int $idProduct): RedirectResponse
    {
        $this->catalog->deleteProduct($idProduct);

        return redirect('/c_new/master_product')->with('success', 'Data berhasil dihapus!');
    }

    public function addTableShow(Request $request): JsonResponse
    {
        return response()->json(['keyword' => (string) $request->input('keyword', '')]);
    }

    public function checkDuplicate(Request $request): JsonResponse
    {
        $kode = (string) $request->input('kode_product', '');
        $excludeRaw = $request->input('exclude_id');
        $excludeId = is_numeric($excludeRaw) ? (int) $excludeRaw : null;

        $exists = $this->catalog->checkDuplicateKodeProduct($kode, $excludeId);

        return response()->json([
            'exists' => $exists,
            'message' => $exists ? 'Kode Product already exists!' : '',
        ]);
    }

    public function updateDiscontinue(Request $request): JsonResponse
    {
        $idProduct = $request->input('id_product');
        $status = $request->input('discontinue');

        if (! is_numeric($idProduct) || ! in_array($status, [0, 1, '0', '1'], true)) {
            return response()->json(['success' => false, 'message' => 'Invalid input.']);
        }

        $ok = $this->catalog->updateProductDiscontinue((int) $idProduct, (int) $status);

        return response()->json(['success' => $ok]);
    }
}
