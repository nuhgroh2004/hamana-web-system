<?php

namespace App\Services\Payroll;

use App\Models\PengaturanBpjsTk;

class CreatePengaturanBpjsTkService
{
    /**
     * @param  array<string, int|float>  $data
     */
    public function handle(array $data): PengaturanBpjsTk
    {
        return PengaturanBpjsTk::create($data);
    }
}
