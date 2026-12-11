<?php

namespace App\Services\Payroll;

use App\Models\Lembur;
use App\Support\LemburCalculator;

class UpdateLemburService
{
    public function handle(Lembur $lembur, array $data): Lembur
    {
        $lembur->update(LemburCalculator::payload($data));

        return $lembur;
    }
}
