<?php

namespace App\Services\Payroll;

use App\Models\Lembur;
use App\Support\LemburCalculator;

class CreateLemburService
{
    public function handle(array $data): Lembur
    {
        return Lembur::create(LemburCalculator::payload($data));
    }
}
