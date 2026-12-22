<?php

namespace App\Http\Middleware;

use App\Models\AdminUser;
use App\Models\OperatorUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /** @var string */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $admin = Auth::guard('admin')->user();
        $operator = Auth::guard('operator')->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'appUrl' => rtrim(url('/'), '/'),
            'auth' => [
                'admin' => $admin instanceof AdminUser ? [
                    'id' => $admin->id,
                    'user_name' => $admin->user_name,
                    'nama_actor' => $admin->nama_actor,
                    'posisi' => $admin->posisi,
                    'divisi' => $admin->divisi,
                    'kode_bagian' => $admin->kode_bagian,
                    'bagian' => $admin->bagian,
                ] : null,
                'operator' => $operator instanceof OperatorUser ? [
                    'id_operator' => $operator->id_operator,
                    'nik' => $operator->nik,
                    'nama_operator' => $operator->nama_operator,
                    'jabatan' => $operator->jabatan,
                    'divisi' => $operator->divisi,
                    'nama_kanit' => $operator->nama_kanit,
                    'line' => $operator->line,
                ] : null,
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'gagal' => $request->session()->get('gagal'),
                'tambah' => $request->session()->get('tambah'),
                'edit' => $request->session()->get('edit'),
                'hapus' => $request->session()->get('hapus'),
                'update' => $request->session()->get('update'),
                'delete' => $request->session()->get('delete'),
                'salah' => $request->session()->get('salah'),
                'sama' => $request->session()->get('sama'),
                'tidak_sama' => $request->session()->get('tidak_sama'),
                'success_change_password' => $request->session()->get('success_change_password'),
                'message' => $request->session()->get('message'),
            ],
        ];
    }
}
