<?php

namespace App\Services\Pegawai;

use App\Models\Intern;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class GetDaftarMagangService
{
    /**
     * Return the formatted intern list for the contract page.
     */
    public function handle(): array
    {
        $today = Carbon::today();

        return Intern::query()
            ->orderBy('nama')
            ->get()
            ->map(fn (Intern $intern) => [
                'id' => $intern->id,
                'nim' => $intern->nim,
                'nama' => $intern->nama,
                'email' => $intern->email,
                'no_telp' => $intern->no_telp,
                'departemen' => $intern->departemen,
                'divisi' => $intern->divisi,
                'status' => $intern->status,
                'aktif' => $intern->status === 'Aktif',
                'sekolah_universitas' => $intern->sekolah_universitas,
                'tanggal_bergabung' => $intern->tanggal_gabung?->format('d/m/Y'),
                'tanggal_keluar' => $intern->tanggal_keluar?->format('d/m/Y'),
                'tanggal_gabung_iso' => $intern->tanggal_gabung?->format('Y-m-d'),
                'tanggal_keluar_iso' => $intern->tanggal_keluar?->format('Y-m-d'),
                'durasi_magang' => $this->rentang($intern->tanggal_gabung, $intern->tanggal_keluar) ?? '-',
                'sisa_waktu_magang' => $this->sisaWaktuMagang(
                    $intern->tanggal_gabung,
                    $intern->tanggal_keluar,
                    $today,
                ),
                'uang_saku' => $intern->uang_saku,
                'uang_saku_format' => 'Rp '.number_format((int) $intern->uang_saku, 0, ',', '.'),
            ])
            ->all();
    }

    /**
     * Period between two dates, in months and days.
     */
    private function rentang(?CarbonInterface $mulai, ?CarbonInterface $selesai): ?string
    {
        if (! $mulai || ! $selesai || $selesai->lt($mulai)) {
            return null;
        }

        $diff = $mulai->diff($selesai);

        return (($diff->y * 12) + $diff->m).' bulan '.$diff->d.' hari';
    }

    private function sisaWaktuMagang(?CarbonInterface $mulai, ?CarbonInterface $selesai, CarbonInterface $today): string
    {
        if (! $mulai || ! $selesai || $selesai->lt($mulai)) {
            return '-';
        }

        if ($today->lt($mulai)) {
            return 'Belum dimulai';
        }

        if ($today->gt($selesai)) {
            return 'Selesai';
        }

        return $this->rentang($today, $selesai) ?? '-';
    }
}
