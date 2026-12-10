<?php

namespace App\Services\Payroll;

use App\Models\MealAllowance;

class UpdateMakanLemburService
{
    public function handle(MealAllowance $makanLembur, array $data): MealAllowance
    {
        $makanLembur->update($data);

        return $makanLembur;
    }
}
