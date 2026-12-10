<?php

namespace App\Services\Payroll;

use App\Models\PengaturanBpjsKesehatan;

class GetPengaturanBpjsKesehatanService
{
    /**
     * Semua pengaturan, yang terakhir diubah lebih dulu.
     *
     * @return list<array<string, int|float>>
     */
    public function handle(): array
    {
        return PengaturanBpjsKesehatan::query()
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (PengaturanBpjsKesehatan $row) => [
                'id' => $row->id,
                'reguler_c' => (float) $row->reguler_c,
                'reguler_e' => (float) $row->reguler_e,
                'dependent_1' => (float) $row->dependent_1,
                'dependent_2' => (float) $row->dependent_2,
                'dependent_3' => (float) $row->dependent_3,
                'batas_upah' => (float) $row->batas_upah,
                'bulan_mulai' => (int) $row->bulan_mulai,
                'tahun_mulai' => (int) $row->tahun_mulai,
            ])
            ->all();
    }
}
