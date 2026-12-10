<?php

namespace App\Services\Payroll;

use App\Models\GolonganBpjs;

class UpdateGolonganBpjsService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(GolonganBpjs $golongan, array $data): GolonganBpjs
    {
        $golongan->update($data);

        return $golongan;
    }
}
