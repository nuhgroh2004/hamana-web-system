<?php

namespace Database\Seeders;

use App\Models\PengaturanBpjsTk;
use Illuminate\Database\Seeder;

class PengaturanBpjsTkSeeder extends Seeder
{
    /**
     * Seed pengaturan BPJS Tenaga Kerja yang berlaku.
     */
    public function run(): void
    {
        PengaturanBpjsTk::updateOrCreate(
            ['tahun_mulai' => 2026, 'bulan_mulai' => 10],
            [
                'jkk' => 0.89,
                'jkm_c' => 0.30,
                'jht_c' => 3.70,
                'jht_e' => 2.00,
                'jp_c' => 2.00,
                'jp_e' => 1.00,
                'batas_upah' => 11086300.00,
            ],
        );
    }
}
