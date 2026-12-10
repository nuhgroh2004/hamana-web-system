<?php

namespace App\Services\Payroll;

use App\Models\Holiday;

class DeleteHariLiburService
{
    public function handle(Holiday $holiday): void
    {
        $holiday->delete();
    }
}
