<?php

namespace App\Http\Controllers\DataAdmin;

use App\Http\Controllers\Controller;
use App\Models\BaganJabatan;
use App\Models\Employee;
use App\Services\DataAdmin\CreateBaganJabatanService;
use App\Services\DataAdmin\DeleteBaganJabatanService;
use App\Services\DataAdmin\GetBaganJabatanService;
use App\Services\DataAdmin\MoveBaganJabatanService;
use App\Services\DataAdmin\PlacePegawaiBaganJabatanService;
use App\Services\DataAdmin\UnplacePegawaiBaganJabatanService;
use App\Services\DataAdmin\UpdateBaganJabatanService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BaganJabatanController extends Controller
{
    public function store(
        Request $request,
        CreateBaganJabatanService $createBagan,
        GetBaganJabatanService $getBagan,
    ) {
        $data = $request->validate([
            'parent_id' => ['required', 'integer', Rule::exists('bagan_jabatans', 'id')],
            'nama' => ['required', 'string', 'max:100'],
        ], [
            'parent_id.required' => 'Jabatan induk wajib dipilih.',
            'parent_id.exists' => 'Jabatan induk tidak ditemukan.',
            'nama.required' => 'Nama jabatan wajib diisi.',
            'nama.max' => 'Nama jabatan maksimal 100 karakter.',
        ]);

        $createBagan->handle($data);

        return response()->json(['data' => $getBagan->handle()], 201);
    }

    public function update(
        Request $request,
        BaganJabatan $jabatan,
        UpdateBaganJabatanService $updateBagan,
        GetBaganJabatanService $getBagan,
    ) {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
        ], [
            'nama.required' => 'Nama jabatan wajib diisi.',
            'nama.max' => 'Nama jabatan maksimal 100 karakter.',
        ]);

        $updateBagan->handle($jabatan, $data);

        return response()->json(['data' => $getBagan->handle()]);
    }

    public function move(
        Request $request,
        BaganJabatan $jabatan,
        MoveBaganJabatanService $moveBagan,
        GetBaganJabatanService $getBagan,
    ) {
        $data = $request->validate([
            'parent_id' => ['required', 'integer', Rule::exists('bagan_jabatans', 'id')],
        ], [
            'parent_id.required' => 'Jabatan tujuan wajib dipilih.',
            'parent_id.exists' => 'Jabatan tujuan tidak ditemukan.',
        ]);

        $moveBagan->handle($jabatan, (int) $data['parent_id']);

        return response()->json(['data' => $getBagan->handle()]);
    }

    public function destroy(
        BaganJabatan $jabatan,
        DeleteBaganJabatanService $deleteBagan,
        GetBaganJabatanService $getBagan,
    ) {
        $deleteBagan->handle($jabatan);

        return response()->json(['data' => $getBagan->handle()]);
    }

    public function place(
        Request $request,
        BaganJabatan $jabatan,
        PlacePegawaiBaganJabatanService $placePegawai,
        GetBaganJabatanService $getBagan,
    ) {
        $data = $request->validate([
            'employee_id' => ['required', 'integer'],
        ], [
            'employee_id.required' => 'Pegawai wajib dipilih.',
            'employee_id.integer' => 'Pegawai tidak valid.',
        ]);

        $placePegawai->handle($jabatan, (int) $data['employee_id']);

        return response()->json(['data' => $getBagan->handle()]);
    }

    public function unplace(
        BaganJabatan $jabatan,
        Employee $employee,
        UnplacePegawaiBaganJabatanService $unplacePegawai,
        GetBaganJabatanService $getBagan,
    ) {
        $unplacePegawai->handle($jabatan, $employee);

        return response()->json(['data' => $getBagan->handle()]);
    }
}
