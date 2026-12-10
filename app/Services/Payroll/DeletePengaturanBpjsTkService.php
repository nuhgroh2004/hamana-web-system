<?php

namespace App\Services\Payroll;

use App\Models\PengaturanBpjsTk;

class DeletePengaturanBpjsTkService
{
    public function handle(PengaturanBpjsTk $pengaturan): void
    {
        $pengaturan->delete();
    }
}
