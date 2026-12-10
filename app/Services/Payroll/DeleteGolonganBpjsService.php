<?php

namespace App\Services\Payroll;

use App\Models\GolonganBpjs;

class DeleteGolonganBpjsService
{
    public function handle(GolonganBpjs $golongan): void
    {
        $golongan->delete();
    }
}
