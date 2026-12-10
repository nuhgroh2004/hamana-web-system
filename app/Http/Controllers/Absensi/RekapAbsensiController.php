<?php

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Models\AttendanceOverride;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveRecord;
use App\Services\Absensi\GetRekapAbsensiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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

        $awal = $data['bulan'].'-01';
        $akhir = date('Y-m-t', strtotime($awal));
        $override = AttendanceOverride::query()
            ->whereBetween('tanggal', [$awal, $akhir])
            ->get()
            ->keyBy(fn (AttendanceOverride $o) => $o->nik.'|'.$o->tanggal->toDateString());

        $cuti = LeaveRecord::query()
            ->where('tanggal_mulai', '<=', $akhir)
            ->where('tanggal_selesai', '>=', $awal)
            ->with(['employee:id,nik,nama,jabatan', 'employee.profile:id,employee_id,departemen'])
            ->get()
            ->filter(fn (LeaveRecord $r) => $r->employee !== null)
            ->groupBy(fn (LeaveRecord $r) => $r->employee->nik);

        $hariLibur = Holiday::query()
            ->whereBetween('tanggal', [$awal, $akhir])
            ->get()
            ->keyBy(fn (Holiday $h) => $h->tanggal->toDateString());

        $pegawai = collect($payload['data'] ?? [])->map(function (array $e) use ($lokal, $override, $cuti, $hariLibur) {
            $emp = $lokal->get($e['nik']);
            $divisi = $emp?->profile?->departemen ?: '-';
            $izin = $cuti->get($e['nik']) ?? collect();

            $attendance = collect($e['attendance'] ?? [])
                ->map(function (array $a) use ($e, $override, $izin, $hariLibur) {
                    $iso = substr((string) ($a['tanggal'] ?? ''), 0, 10);
                    $c = $izin->first(fn (LeaveRecord $r) => $r->tanggal_mulai->toDateString() <= $iso
                        && $iso <= $r->tanggal_selesai->toDateString());

                    if ($c) {
                        $a = $this->terapkanCuti($a, $c);
                    }

                    $o = $override->get($e['nik'].'|'.$iso);

                    if ($o) {
                        $a = $this->terapkanOverride($a, $o);
                    }

                    $h = $hariLibur->get($iso);

                    return $h ? $this->terapkanHariLibur($a, $h) : $a;
                })
                ->values();

            return [
                'nik' => $e['nik'],
                'nama' => $e['nama'],
                'departemen' => $divisi,
                '_div' => $divisi,
                'jabatan' => $emp?->jabatan,
                'total_berangkat' => $attendance
                    ->filter(fn (array $a) => ! empty($a['jam_masuk']) || ! empty($a['jam_keluar']))
                    ->count(),
                'attendance' => $attendance,
            ];
        })->values();

        // Karyawan yang punya riwayat cuti/sakit tetapi tidak ada di API absensi
        // tetap ditampilkan supaya status dan keterangannya terlihat.
        $nikApi = $pegawai->pluck('nik')->all();

        $cuti->each(function ($records, $nik) use (&$pegawai, $nikApi, $awal, $akhir) {
            if (in_array($nik, $nikApi, true)) {
                return;
            }

            $attendance = [];

            $records->each(function (LeaveRecord $r) use (&$attendance, $awal, $akhir) {
                $mulai = Carbon::parse(max($r->tanggal_mulai->toDateString(), $awal));
                $selesai = min($r->tanggal_selesai->toDateString(), $akhir);

                for (; $mulai->toDateString() <= $selesai; $mulai->addDay()) {
                    $tanggal = $mulai->toDateString();
                    $attendance[$tanggal] = [
                        'tanggal' => $tanggal,
                        'jam_masuk' => null,
                        'tanggal_masuk' => null,
                        'status_masuk' => null,
                        'jam_keluar' => null,
                        'tanggal_keluar' => null,
                        'status_keluar' => null,
                        'status_absensi' => $r->jenis,
                        'keterangan' => $r->jenis,
                        'cuti' => true,
                    ];
                }
            });

            ksort($attendance);

            $employee = $records->first()->employee;
            $divisi = $employee->profile?->departemen ?: '-';

            $pegawai->push([
                'nik' => $nik,
                'nama' => $employee->nama,
                'departemen' => $divisi,
                '_div' => $divisi,
                'jabatan' => $employee->jabatan,
                'total_berangkat' => 0,
                'attendance' => array_values($attendance),
            ]);
        });

        $libur = [];
        $pegawai
            ->flatMap(fn (array $e) => $e['attendance'])
            ->each(function (array $a) use (&$libur) {
                $tanggal = substr((string) ($a['tanggal'] ?? ''), 0, 10);

                if ($tanggal === '') {
                    return;
                }

                if (! empty($a['libur_nama'])) {
                    $libur[$tanggal] = $a['libur_nama'];
                } elseif (($a['status_absensi'] ?? null) === 'Hari Libur') {
                    $libur[$tanggal] ??= 'Hari Libur';
                }
            });

        $hariLibur->each(function (Holiday $h) use (&$libur) {
            $libur[$h->tanggal->toDateString()] = $h->nama;
        });

        ksort($libur);

        return response()->json([
            'periode' => $payload['period']['month'] ?? $data['bulan'],
            'timezone' => $payload['period']['timezone'] ?? 'Asia/Jakarta',
            'data' => $pegawai,
            'libur' => collect($libur)
                ->map(fn (string $nama, string $tanggal) => ['tanggal' => $tanggal, 'nama' => $nama])
                ->values(),
        ]);
    }

    /**
     * Tempelkan riwayat cuti/sakit lokal ke satu hari absensi API.
     *
     * Hari libur tidak ditimpa. Hari yang sudah ada tap tetap hadir dan hanya
     * keterangannya diisi; hari tanpa tap memakai jenis cuti sebagai status.
     *
     * @param  array<string, mixed>  $a
     * @return array<string, mixed>
     */
    private function terapkanCuti(array $a, LeaveRecord $r): array
    {
        if (($a['status_absensi'] ?? null) === 'Hari Libur') {
            return $a;
        }

        $a['cuti'] = true;
        $a['keterangan'] = $r->jenis;

        if (empty($a['jam_masuk']) && empty($a['jam_keluar'])) {
            $a['status_absensi'] = $r->jenis;
        }

        return $a;
    }

    /**
     * Tempelkan hari libur lokal ke satu hari absensi API.
     *
     * Cuti/izin/dinas tetap menang. Hari tanpa tap menjadi Hari Libur dan
     * keterangannya memakai nama hari libur; hari yang sudah ada tap hanya
     * diberi penanda libur_nama agar tetap terhitung hadir.
     *
     * @param  array<string, mixed>  $a
     * @return array<string, mixed>
     */
    private function terapkanHariLibur(array $a, Holiday $h): array
    {
        if (preg_match('/^(Cuti|Sakit|Izin|Dinas)\b/', (string) ($a['status_absensi'] ?? ''))) {
            return $a;
        }

        $a['libur_nama'] = $h->nama;

        if (empty($a['jam_masuk']) && empty($a['jam_keluar'])) {
            $a['status_absensi'] = 'Hari Libur';
            $a['keterangan'] = $h->nama;
        } elseif (($a['keterangan'] ?? '') === '') {
            $a['keterangan'] = $h->nama;
        }

        return $a;
    }

    /**
     * Tempelkan input lokal (absen manual / dinas) ke satu hari absensi API.
     *
     * @param  array<string, mixed>  $a
     * @return array<string, mixed>
     */
    private function terapkanOverride(array $a, AttendanceOverride $o): array
    {
        $a['override'] = true;

        if ($o->jenis === 'dinas') {
            $a['status_absensi'] = $o->keterangan;
            $a['keterangan'] = $o->keterangan;

            return $a;
        }

        $a['jam_masuk'] = $o->jam_masuk;
        $a['jam_keluar'] = $o->jam_keluar;

        // Samakan dengan aturan halaman: masuk setelah 08:00 terlambat,
        // keluar sebelum 17:00 pulang lebih awal.
        $masuk = $o->jam_masuk ? substr($o->jam_masuk, 0, 5) : null;
        $keluar = $o->jam_keluar ? substr($o->jam_keluar, 0, 5) : null;
        $a['status_masuk'] = $masuk ? ($masuk > '08:00' ? 'Terlambat' : 'Tepat Waktu') : null;
        $a['status_keluar'] = $keluar ? ($keluar < '17:00' ? 'Pulang Lebih Awal' : 'Tepat Waktu') : null;
        $a['status_absensi'] = $o->jam_masuk || $o->jam_keluar ? 'Lengkap' : 'Tidak Ada Tap';

        return $a;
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
