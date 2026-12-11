<?php

namespace App\Services\Payroll;

use App\Models\AttendanceEntry;

class CreateKehadiranService
{
    public function handle(array $data): AttendanceEntry
    {
        return AttendanceEntry::create($data);
    }
}
