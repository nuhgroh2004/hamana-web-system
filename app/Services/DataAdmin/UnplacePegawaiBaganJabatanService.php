<?php

namespace App\Services\DataAdmin;

use App\Models\BaganJabatan;
use App\Models\Employee;

class UnplacePegawaiBaganJabatanService
{
    /**
     * Remove an employee from a position.
     */
    public function handle(BaganJabatan $jabatan, Employee $employee): void
    {
        $jabatan->employees()->detach($employee->id);
    }
}
