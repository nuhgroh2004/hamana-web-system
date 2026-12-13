<?php

namespace App\Services\Payroll;

use App\Models\LainLain;

class UpdateLainLainService
{
    public function handle(LainLain $lainLain, array $data): LainLain
    {
        unset($data['kom_mode'], $data['kom_bulan']);

        $lainLain->update($data);

        return $lainLain;
    }
}
