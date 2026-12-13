<?php

namespace App\Services\Payroll;

use App\Models\LainLain;

class DeleteLainLainService
{
    public function handle(LainLain $lainLain): void
    {
        $lainLain->delete();
    }
}
