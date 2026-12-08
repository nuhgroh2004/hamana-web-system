<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Services\Absensi\GetRekapAbsensiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class RekapAbsensiController extends Controller
{
    /**
     * Rekap absensi satu bulan, disinkronkan dari API rekap publik.
     */
    public function bulan(Request $request, GetRekapAbsensiService $rekap): JsonResponse
    {
        $data = $request->validate([
            'bulan' => ['required', 'date_format:Y-m'],
        ]);

        try {
            $payload = $rekap->bulan($data['bulan']);
        } catch (RuntimeException) {
            return response()->json(['message' => 'Rekap absensi tidak dapat dimuat dari API.'], 502);
        }

        $lokal = Employee::query()
            ->whereIn('nik', collect($payload['data'] ?? [])->pluck('nik')->all())
            ->with('profile:id,employee_id,departemen')
            ->get(['id', 'nik', 'jabatan'])
            ->keyBy('nik');

        $pegawai = collect($payload['data'] ?? [])->map(function (array $e) use ($lokal) {
            $emp = $lokal->get($e['nik']);
            $divisi = $emp?->profile?->departemen ?: '-';

            return [
                'nik' => $e['nik'],
                'nama' => $e['nama'],
                'departemen' => $divisi,
                '_div' => $divisi,
                'jabatan' => $emp?->jabatan,
                'total_berangkat' => (int) ($e['jumlah_berangkat'] ?? 0),
                'attendance' => $e['attendance'] ?? [],
            ];
        })->values();

        $libur = $pegawai
            ->flatMap(fn (array $e) => $e['attendance'])
            ->filter(fn (array $a) => ($a['status_absensi'] ?? null) === 'Hari Libur')
            ->pluck('tanggal')
            ->unique()
            ->sort()
            ->map(fn (string $tanggal) => ['tanggal' => $tanggal, 'nama' => 'Hari Libur'])
            ->values();

        return response()->json([
            'periode' => $payload['period']['month'] ?? $data['bulan'],
            'timezone' => $payload['period']['timezone'] ?? 'Asia/Jakarta',
            'data' => $pegawai,
            'libur' => $libur,
        ]);
    }

    /**
     * Agregat per departemen per bulan untuk satu tahun.
     */
    public function tahun(Request $request, GetRekapAbsensiService $rekap): JsonResponse
    {
        $data = $request->validate([
            'tahun' => ['required', 'date_format:Y'],
        ]);

        try {
            return response()->json(['data' => $rekap->tahun($data['tahun'])]);
        } catch (RuntimeException) {
            return response()->json(['message' => 'Rekap absensi tahunan tidak dapat dimuat dari API.'], 502);
        }
    }
}
