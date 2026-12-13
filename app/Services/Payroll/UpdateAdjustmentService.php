<?php

namespace App\Services\Payroll;

use App\Models\Adjustment;

class UpdateAdjustmentService
{
    public function handle(Adjustment $adjustment, array $data): Adjustment
    {
        $adjustment->update($data);

        return $adjustment;
    }
}
