<?php

namespace App\Services\Payroll;

use App\Models\EmployeePayroll;
use Illuminate\Validation\ValidationException;

class HitungKompensasiPkwtService
{
    /**
     * Kompensasi PKWT = bulan / 12 x gaji tetap, sama dengan dasar gapok payroll.
     */
    public function handle(int $employeeId, int $bulan): float
    {
        $payroll = EmployeePayroll::query()
            ->where('employee_id', $employeeId)
            ->first();

        $gaji = $payroll
            ? (float) $payroll->gaji_pokok
                + (float) $payroll->tunjangan_profesional
                + (float) $payroll->tunjangan_jabatan
                + (float) $payroll->add_job
            : 0;

        if ($gaji <= 0) {
            throw ValidationException::withMessages([
                'kom_bulan' => 'Gaji tetap karyawan ini belum diisi, kompensasi PKWT tidak bisa dihitung.',
            ]);
        }

        return round($gaji * $bulan / 12, 2);
    }
}
