<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\Rapel;

class GetRapelService
{
    /**
     * Data rapel beserta daftar pegawai untuk formulir.
     */
    public function handle(): array
    {
        $rows = Rapel::query()
            ->with('employee:id,nik,nama,jabatan')
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->orderBy('employee_id')
            ->get();

        return [
            'data' => $rows->map(fn (Rapel $row) => [
                'id' => $row->id,
                'pegawai_id' => $row->employee_id,
                'nik' => $row->employee?->nik,
                'nama' => $row->employee?->nama,
                'jabatan' => $row->employee?->jabatan,
                'bulan' => $row->bulan,
                'tahun' => $row->tahun,
                'jumlah' => (float) $row->jumlah,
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
