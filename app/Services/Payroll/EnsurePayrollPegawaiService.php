<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\EmployeePayroll;

class EnsurePayrollPegawaiService
{
    /**
     * Pastikan setiap pegawai punya baris payroll; nilai yang belum ada dibiarkan null.
     */
    public function handle(): void
    {
        Employee::query()
            ->forDataPegawai()
            ->whereDoesntHave('payroll')
            ->pluck('id')
            ->each(fn (int $id) => EmployeePayroll::query()->create(['employee_id' => $id]));
    }
}
