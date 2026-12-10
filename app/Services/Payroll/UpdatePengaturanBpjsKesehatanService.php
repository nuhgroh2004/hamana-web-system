<?php

namespace App\Services\Payroll;

use App\Models\PengaturanBpjsKesehatan;

class UpdatePengaturanBpjsKesehatanService
{
    /**
     * @param  array<string, int|float>  $data
     */
    public function handle(PengaturanBpjsKesehatan $pengaturan, array $data): PengaturanBpjsKesehatan
    {
        $pengaturan->update($data);

        return $pengaturan;
    }
}
