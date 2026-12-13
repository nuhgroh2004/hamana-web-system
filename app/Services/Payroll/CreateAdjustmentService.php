<?php

namespace App\Services\Payroll;

use App\Models\Adjustment;

class CreateAdjustmentService
{
    /**
     * Simpan adjustment untuk satu karyawan dan periode. Bila sudah ada,
     * data periode tersebut diperbarui agar tidak ada baris ganda.
     */
    public function handle(array $data): Adjustment
    {
        return Adjustment::query()->updateOrCreate(
            [
                'employee_id' => $data['employee_id'],
                'bulan' => $data['bulan'],
                'tahun' => $data['tahun'],
            ],
            [
                'proporsional' => $data['proporsional'],
                'deduction' => $data['deduction'],
                'ket_proporsional' => $data['ket_proporsional'],
                'ket_deduction' => $data['ket_deduction'],
            ],
        );
    }
}
