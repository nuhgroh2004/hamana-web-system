<?php

namespace App\Services\DataAdmin;

use App\Models\BaganJabatan;

class UpdateBaganJabatanService
{
    /**
     * Rename an existing position.
     */
    public function handle(BaganJabatan $jabatan, array $data): BaganJabatan
    {
        $jabatan->nama = trim((string) $data['nama']);
        $jabatan->save();

        return $jabatan;
    }
}
