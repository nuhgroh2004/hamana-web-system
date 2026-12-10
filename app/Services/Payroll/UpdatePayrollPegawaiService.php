<?php

namespace App\Services\Payroll;

use App\Models\Employee;

class UpdatePayrollPegawaiService
{
    /**
     * Simpan data payroll seorang pegawai; nilai kosong disimpan sebagai null.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Employee $employee, array $data): void
    {
        $employee->payroll()->updateOrCreate([], $data);
    }
}
