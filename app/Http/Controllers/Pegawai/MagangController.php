<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\Intern;
use App\Services\Pegawai\CreateMagangService;
use App\Services\Pegawai\DeleteMagangService;
use App\Services\Pegawai\GetDaftarMagangService;
use App\Services\Pegawai\UpdateMagangService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MagangController extends Controller
{
    public function store(
        Request $request,
        CreateMagangService $createMagang,
        GetDaftarMagangService $getDaftarMagang,
    ): JsonResponse {
        $createMagang->handle($this->validated($request));

        return response()->json([
            'magang' => $getDaftarMagang->handle(),
        ], 201);
    }

    public function update(
        Request $request,
        Intern $magang,
        UpdateMagangService $updateMagang,
        GetDaftarMagangService $getDaftarMagang,
    ): JsonResponse {
        $updateMagang->handle($magang, $this->validated($request, $magang));

        return response()->json([
            'magang' => $getDaftarMagang->handle(),
        ]);
    }

    public function destroy(
        Intern $magang,
        DeleteMagangService $deleteMagang,
        GetDaftarMagangService $getDaftarMagang,
    ): JsonResponse {
        $deleteMagang->handle($magang);

        return response()->json([
            'magang' => $getDaftarMagang->handle(),
        ]);
    }

    /**
     * Validate a complete intern record; every field is required.
     */
    private function validated(Request $request, ?Intern $intern = null): array
    {
        return $request->validate([
            'nim' => ['required', 'string', 'max:50', Rule::unique('interns', 'nim')->ignore($intern?->id)],
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'no_telp' => ['required', 'string', 'max:30'],
            'departemen' => ['required', 'string', 'max:255'],
            'divisi' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', 'in:Aktif,Tidak Aktif'],
            'sekolah_universitas' => ['required', 'string', 'max:255'],
            'tanggal_gabung' => ['required', 'date'],
            'tanggal_keluar' => ['required', 'date', 'after_or_equal:tanggal_gabung'],
            'uang_saku' => ['required', 'integer', 'min:0', 'max:999999999999'],
        ], [
            'nim.required' => 'NIM wajib diisi.',
            'nim.unique' => 'NIM sudah terdaftar.',
            'nama.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'no_telp.required' => 'No telpon wajib diisi.',
            'departemen.required' => 'Departemen wajib diisi.',
            'divisi.required' => 'Divisi wajib diisi.',
            'status.required' => 'Status wajib diisi.',
            'status.in' => 'Status tidak valid.',
            'sekolah_universitas.required' => 'Sekolah/universitas wajib diisi.',
            'tanggal_gabung.required' => 'Tanggal bergabung wajib diisi.',
            'tanggal_gabung.date' => 'Tanggal bergabung tidak valid.',
            'tanggal_keluar.required' => 'Tanggal keluar wajib diisi.',
            'tanggal_keluar.date' => 'Tanggal keluar tidak valid.',
            'tanggal_keluar.after_or_equal' => 'Tanggal keluar tidak boleh sebelum tanggal bergabung.',
            'uang_saku.required' => 'Uang saku wajib diisi.',
            'uang_saku.integer' => 'Uang saku harus berupa angka bulat.',
            'uang_saku.min' => 'Uang saku tidak boleh negatif.',
        ]);
    }
}
