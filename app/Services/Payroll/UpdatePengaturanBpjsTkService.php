<?php

namespace App\Services\Payroll;

use App\Models\PengaturanBpjsTk;

class UpdatePengaturanBpjsTkService
{
    /**
     * @param  array<string, int|float>  $data
     */
    public function handle(PengaturanBpjsTk $pengaturan, array $data): PengaturanBpjsTk
    {
        $pengaturan->update($data);

        return $pengaturan;
    }
}
