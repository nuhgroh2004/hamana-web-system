<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Models\AttendanceOverride;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceOverrideController extends Controller
{
    /**
     * Simpan input absen manual atau dinas untuk satu karyawan pada satu tanggal.
     * Data hanya disimpan di sistem ini; API rekap tidak diubah.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nik' => ['required', 'string', 'max:30'],
            'nama' => ['nullable', 'string', 'max:255'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jenis' => ['required', 'in:absen,dinas'],
            'jam_masuk' => ['nullable', 'date_format:H:i'],
            'jam_keluar' => ['nullable', 'date_format:H:i'],
            'jenis_dinas' => ['required_if:jenis,dinas', 'in:dalam,luar'],
        ]);

        $dinas = $data['jenis'] === 'dinas';

        $override = AttendanceOverride::query()->updateOrCreate(
            ['nik' => $data['nik'], 'tanggal' => $data['tanggal']],
            [
                'nama' => $data['nama'] ?? null,
                'jenis' => $data['jenis'],
                'jam_masuk' => $dinas ? null : ($data['jam_masuk'] ?? null),
                'jam_keluar' => $dinas ? null : ($data['jam_keluar'] ?? null),
                'jenis_dinas' => $dinas ? $data['jenis_dinas'] : null,
                'keterangan' => $dinas
                    ? ($data['jenis_dinas'] === 'luar' ? 'Dinas Luar Kota' : 'Dinas Dalam Kota')
                    : null,
                'user_id' => $request->user()?->id,
            ],
        );

        return response()->json(['data' => $override]);
    }

    /**
     * Hapus input lokal (dinas / absen) sehingga tampilan kembali ke data API.
     */
    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nik' => ['required', 'string', 'max:30'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
        ]);

        AttendanceOverride::query()
            ->where('nik', $data['nik'])
            ->whereDate('tanggal', $data['tanggal'])
            ->delete();

        return response()->json(['ok' => true]);
    }
}
