<?php

namespace App\Services\Payroll;

use App\Models\MealAllowance;

class DeleteMakanLemburService
{
    public function handle(MealAllowance $makanLembur): void
    {
        $makanLembur->delete();
    }
}
