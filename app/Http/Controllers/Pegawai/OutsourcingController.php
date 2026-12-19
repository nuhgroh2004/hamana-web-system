<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\Outsourcing;
use App\Services\Pegawai\CreateOutsourcingService;
use App\Services\Pegawai\DeleteOutsourcingService;
use App\Services\Pegawai\GetDaftarOutsourcingService;
use App\Services\Pegawai\UpdateOutsourcingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OutsourcingController extends Controller
{
    public function store(
        Request $request,
        CreateOutsourcingService $createOutsourcing,
        GetDaftarOutsourcingService $getDaftarOutsourcing,
    ): JsonResponse {
        $createOutsourcing->handle($this->validated($request));

        return response()->json([
            'outsourcing' => $getDaftarOutsourcing->handle(),
        ], 201);
    }

    public function update(
        Request $request,
        Outsourcing $outsourcing,
        UpdateOutsourcingService $updateOutsourcing,
        GetDaftarOutsourcingService $getDaftarOutsourcing,
    ): JsonResponse {
        $updateOutsourcing->handle($outsourcing, $this->validated($request, $outsourcing));

        return response()->json([
            'outsourcing' => $getDaftarOutsourcing->handle(),
        ]);
    }

    public function destroy(
        Outsourcing $outsourcing,
        DeleteOutsourcingService $deleteOutsourcing,
        GetDaftarOutsourcingService $getDaftarOutsourcing,
    ): JsonResponse {
        $deleteOutsourcing->handle($outsourcing);

        return response()->json([
            'outsourcing' => $getDaftarOutsourcing->handle(),
        ]);
    }

    /**
     * Validate a complete outsourcing record; every field is required.
     */
    private function validated(Request $request, ?Outsourcing $outsourcing = null): array
    {
        return $request->validate([
            'no_ktp' => ['required', 'string', 'max:50', Rule::unique('outsourcings', 'no_ktp')->ignore($outsourcing?->id)],
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'no_telp' => ['required', 'string', 'max:30'],
            'departemen' => ['required', 'string', 'max:255'],
            'divisi' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', 'in:Aktif,Tidak Aktif'],
        ], [
            'no_ktp.required' => 'No KTP wajib diisi.',
            'no_ktp.unique' => 'No KTP sudah terdaftar.',
            'nama.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'no_telp.required' => 'No telpon wajib diisi.',
            'departemen.required' => 'Departemen wajib diisi.',
            'divisi.required' => 'Divisi wajib diisi.',
            'status.required' => 'Status wajib diisi.',
            'status.in' => 'Status tidak valid.',
        ]);
    }
}
