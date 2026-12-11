<?php

namespace App\Services\Payroll;

use App\Models\AttendanceEntry;

class UpdateKehadiranService
{
    public function handle(AttendanceEntry $kehadiran, array $data): AttendanceEntry
    {
        $kehadiran->update($data);

        return $kehadiran;
    }
}
