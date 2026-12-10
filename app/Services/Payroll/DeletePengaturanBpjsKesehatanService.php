<?php

namespace App\Services\Payroll;

use App\Models\PengaturanBpjsKesehatan;

class DeletePengaturanBpjsKesehatanService
{
    public function handle(PengaturanBpjsKesehatan $pengaturan): void
    {
        $pengaturan->delete();
    }
}
