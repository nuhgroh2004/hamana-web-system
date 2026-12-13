<?php

namespace App\Services\Payroll;

use App\Models\Adjustment;

class DeleteAdjustmentService
{
    public function handle(Adjustment $adjustment): void
    {
        $adjustment->delete();
    }
}
