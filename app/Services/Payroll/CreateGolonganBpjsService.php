<?php

namespace App\Services\Payroll;

use App\Models\GolonganBpjs;

class CreateGolonganBpjsService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): GolonganBpjs
    {
        return GolonganBpjs::create($data);
    }
}
