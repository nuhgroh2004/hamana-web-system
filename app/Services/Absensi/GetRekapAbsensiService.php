<?php

namespace App\Services\Absensi;

use App\Models\AttendanceRecapMonth;
use App\Models\Employee;
use App\Models\Holiday;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class GetRekapAbsensiService
{
    /**
     * Rekap satu bulan (YYYY-MM) dari cache database, disinkronkan dari API
     * bila cache lebih tua dari REKAP_SYNC_TTL.
     *
     * @return array<string, mixed>
     */
    public function bulan(string $periode): array
    {
        $tersimpan = AttendanceRecapMonth::query()->where('periode', $periode)->first();
        $ttl = max(0, (int) config('services.rekap_absensi.ttl', 300));

        if ($tersimpan && $tersimpan->synced_at?->gt(now()->subSeconds($ttl))) {
            return $tersimpan->payload;
        }

        try {
            $payload = $this->ambil($periode);
        } catch (Throwable $e) {
            report($e);

            if ($tersimpan) {
                return $tersimpan->payload;
            }

            throw new RuntimeException('Rekap absensi tidak dapat diambil dari API.', 0, $e);
        }

        AttendanceRecapMonth::query()->updateOrCreate(
            ['periode' => $periode],
            ['payload' => $payload, 'synced_at' => now()],
        );

        return $payload;
    }

    /**
     * Agregat per departemen per bulan untuk satu tahun.
     *
     * @return array<string, mixed>
     */
    public function tahun(string $tahun): array
    {
        $sekarang = now('Asia/Jakarta');
        $batas = $tahun < $sekarang->format('Y') ? 12 : ($tahun === $sekarang->format('Y') ? (int) $sekarang->format('n') : 0);

        $bulan = array_fill(0, 12, []);
        $nikDivisi = [];
        $liburTahun = [];

        for ($n = 1; $n <= $batas; $n++) {
            $periode = sprintf('%s-%02d', $tahun, $n);
            $awal = $periode.'-01';
            $akhir = date('Y-m-t', strtotime($awal));
            $hariLibur = Holiday::query()
                ->whereBetween('tanggal', [$awal, $akhir])
                ->get()
                ->keyBy(fn (Holiday $h) => $h->tanggal->toDateString());

            $hariLibur->each(function (Holiday $h) use (&$liburTahun) {
                $liburTahun[$h->tanggal->toDateString()] = $h->nama;
            });

            $payload = $this->bulan($periode);
            $divisi = $this->departemen(collect($payload['data'] ?? [])->pluck('nik')->all());

            foreach ($payload['data'] ?? [] as $pegawai) {
                $div = $divisi[$pegawai['nik']] ?? '-';
                $nikDivisi[$pegawai['nik']] = $div;
                $x = $bulan[$n - 1][$div] ?? [
                    'berangkat' => 0, 'hari' => 0, 'tidak' => 0, 'terlambat' => 0,
                    'dinas' => 0, 'sakit' => 0, 'cuti_tahunan' => 0, 'cuti_haid' => 0,
                    'eksternal' => 0, 'lembur' => 0,
                ];

                foreach ($pegawai['attendance'] ?? [] as $a) {
                    $tanggal = substr((string) ($a['tanggal'] ?? ''), 0, 10);

                    if ($tanggal === '' || $tanggal > $sekarang->toDateString()) {
                        continue;
                    }

                    $status = (string) ($a['status_absensi'] ?? '');

                    if ($status === 'Hari Libur') {
                        $liburTahun[$tanggal] ??= 'Hari Libur';

                        continue;
                    }

                    if ($hariLibur->has($tanggal)) {
                        continue;
                    }

                    if (preg_match('/^Dinas\b/', $status)) {
                        $x['dinas']++;

                        continue;
                    }

                    if (preg_match('/^Sakit\b/', $status)) {
                        $x['sakit']++;

                        continue;
                    }

                    if (preg_match('/^Cuti Haid\b/', $status)) {
                        $x['cuti_haid']++;

                        continue;
                    }

                    if (preg_match('/^Cuti (Tahunan|Biasa|Setengah Hari)\b/', $status)) {
                        $x['cuti_tahunan']++;

                        continue;
                    }

                    if (preg_match('/^Izin Keluar Kantor\b/', $status)) {
                        $x['eksternal']++;

                        continue;
                    }

                    if (preg_match('/^(Cuti|Sakit|Izin|Dinas)\b/', $status)) {
                        continue;
                    }

                    $x['hari']++;

                    if (! empty($a['jam_masuk']) || ! empty($a['jam_keluar'])) {
                        $x['berangkat']++;
                    } else {
                        $x['tidak']++;
                    }

                    if (($a['status_masuk'] ?? null) === 'Terlambat') {
                        $x['terlambat']++;
                    }
                }

                $bulan[$n - 1][$div] = $x;
            }
        }

        return [
            'tahun' => (string) $tahun,
            'bulan' => $bulan,
            'karyawan' => array_count_values($nikDivisi),
            'libur' => collect($liburTahun)
                ->sortKeys()
                ->map(fn (string $nama, string $tanggal) => ['tanggal' => $tanggal, 'nama' => $nama])
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  list<string>  $niks
     * @return array<string, string>
     */
    private function departemen(array $niks): array
    {
        if ($niks === []) {
            return [];
        }

        return Employee::query()
            ->whereIn('nik', $niks)
            ->with('profile:id,employee_id,departemen')
            ->get(['id', 'nik'])
            ->mapWithKeys(fn (Employee $employee) => [$employee->nik => $employee->profile?->departemen ?: '-'])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function ambil(string $periode): array
    {
        $url = (string) config('services.rekap_absensi.url');
        $key = (string) config('services.rekap_absensi.key');
        $ca = config('services.rekap_absensi.ca_bundle');

        if ($url === '' || $key === '') {
            throw new RuntimeException('URL atau kunci API rekap absensi belum diatur.');
        }

        return (array) Http::withHeaders(['X-API-Key' => $key])
            ->withOptions([
                'verify' => $ca && is_file($ca) ? $ca : true,
                'timeout' => 30,
            ])
            ->get($url, ['month' => $periode])
            ->throw()
            ->json();
    }
}
