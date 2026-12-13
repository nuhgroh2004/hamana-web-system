<?php

namespace App\Services\Payroll;

use App\Models\Adjustment;
use App\Models\Employee;

class GetAdjustmentService
{
    /**
     * Data adjustment beserta daftar pegawai untuk formulir.
     */
    public function handle(): array
    {
        $rows = Adjustment::query()
            ->with('employee:id,nik,nama,jabatan')
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->orderBy('employee_id')
            ->get();

        return [
            'data' => $rows->map(fn (Adjustment $row) => [
                'id' => $row->id,
                'pegawai_id' => $row->employee_id,
                'nik' => $row->employee?->nik,
                'nama' => $row->employee?->nama,
                'jabatan' => $row->employee?->jabatan,
                'bulan' => $row->bulan,
                'tahun' => $row->tahun,
                'proporsional' => (float) $row->proporsional,
                'deduction' => (float) $row->deduction,
                'ket_proporsional' => $row->ket_proporsional,
                'ket_deduction' => $row->ket_deduction,
                'input' => $row->created_at?->format('Y-m-d H:i:s'),
            ])->all(),
            'pegawai' => Employee::query()
                ->forDataPegawai()
                ->orderBy('nama')
                ->get(['id', 'nik', 'nama', 'jabatan'])
                ->map(fn (Employee $employee) => [
                    'id' => $employee->id,
                    'nik' => $employee->nik,
                    'nama' => $employee->nama,
                    'jabatan' => $employee->jabatan,
                ])->all(),
        ];
    }
}
