<?php

namespace App\Services\Payroll;

use App\Models\PengaturanBpjsTk;

class GetPengaturanBpjsTkService
{
    /**
     * Semua pengaturan, periode terbaru lebih dulu.
     *
     * @return list<array<string, int|float>>
     */
    public function handle(): array
    {
        return PengaturanBpjsTk::query()
            ->orderByDesc('tahun_mulai')
            ->orderByDesc('bulan_mulai')
            ->get()
            ->map(fn (PengaturanBpjsTk $row) => [
                'id' => $row->id,
                'jkk' => (float) $row->jkk,
                'jkm_c' => (float) $row->jkm_c,
                'jht_c' => (float) $row->jht_c,
                'jht_e' => (float) $row->jht_e,
                'jp_c' => (float) $row->jp_c,
                'jp_e' => (float) $row->jp_e,
                'batas_upah' => (float) $row->batas_upah,
                'bulan_mulai' => (int) $row->bulan_mulai,
                'tahun_mulai' => (int) $row->tahun_mulai,
            ])
            ->all();
    }
}
