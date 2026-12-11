<?php

namespace App\Services\Payroll;

use App\Models\AttendanceEntry;

class DeleteKehadiranService
{
    public function handle(AttendanceEntry $kehadiran): void
    {
        $kehadiran->delete();
    }
}
