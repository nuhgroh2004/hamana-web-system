<?php

namespace App\Services\Payroll;

use App\Models\PengaturanBpjsKesehatan;

class CreatePengaturanBpjsKesehatanService
{
    /**
     * @param  array<string, int|float>  $data
     */
    public function handle(array $data): PengaturanBpjsKesehatan
    {
        return PengaturanBpjsKesehatan::create($data);
    }
}
