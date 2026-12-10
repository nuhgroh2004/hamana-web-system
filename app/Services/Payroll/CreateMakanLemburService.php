<?php

namespace App\Services\Payroll;

use App\Models\MealAllowance;

class CreateMakanLemburService
{
    public function handle(array $data): MealAllowance
    {
        return MealAllowance::create($data);
    }
}
