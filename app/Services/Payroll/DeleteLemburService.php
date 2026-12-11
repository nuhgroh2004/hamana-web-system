<?php

namespace App\Services\Payroll;

use App\Models\Lembur;

class DeleteLemburService
{
    public function handle(Lembur $lembur): void
    {
        $lembur->delete();
    }
}
