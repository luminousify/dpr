<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Services\Master\MasterAllowlist;
use App\Services\Master\MasterCrudService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class MasterCrudController extends Controller
{
    public function __construct(
        private readonly MasterCrudService $crudService,
    ) {}

    public function add(Request $request, string $table, string $redirect): RedirectResponse
    {
        try {
            $safeRedirect = MasterAllowlist::validateRedirect('c_new', $redirect);
            $rows = $request->input('user', []);
            if (! is_array($rows)) {
                $rows = [];
            }

            if ($request->filled('simpan') || $rows !== []) {
                $this->crudService->addRows('c_new', $table, $rows);
            }
        } catch (InvalidArgumentException) {
            abort(403, 'Target not allowlisted.');
        }

        return redirect('/c_new/'.$safeRedirect)->with('tambah', 'Data berhasil di tambahkan!');
    }

    public function edit(Request $request, string $table, string $redirect): RedirectResponse
    {
        try {
            $safeRedirect = MasterAllowlist::validateRedirect('c_new', $redirect);
            $id = (string) $request->input('id', '');
            $where = (string) $request->input('where', MasterAllowlist::primaryKeyFor('c_new', $table));
            $rows = $request->input('user', []);
            if (! is_array($rows)) {
                $rows = [];
            }

            $this->crudService->editRows('c_new', $table, $where, $id, $rows);
        } catch (InvalidArgumentException) {
            abort(403, 'Target not allowlisted.');
        }

        return redirect('/c_new/'.$safeRedirect)->with('edit', 'Data berhasil di edit!');
    }

    public function delete(string $redirect, string $table, string $where, string $id): RedirectResponse
    {
        try {
            $safeRedirect = MasterAllowlist::validateRedirect('c_new', $redirect);
            $this->crudService->deleteRow('c_new', $table, $where, $id);
        } catch (InvalidArgumentException) {
            abort(403, 'Target not allowlisted.');
        }

        return redirect('/c_new/'.$safeRedirect)->with('hapus', 'Data berhasil di hapus!');
    }
}
