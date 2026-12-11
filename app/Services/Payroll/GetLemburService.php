<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\Lembur;

class GetLemburService
{
    /**
     * Data lembur beserta daftar pegawai untuk formulir.
     */
    public function handle(): array
    {
        $rows = Lembur::query()
            ->with('employee:id,nik,nama,jabatan')
            ->orderByDesc('tanggal')
            ->orderBy('employee_id')
            ->get();

        return [
            'data' => $rows->map(fn (Lembur $row) => [
                'id' => $row->id,
                'pegawai_id' => $row->employee_id,
                'nik' => $row->employee?->nik,
                'nama' => $row->employee?->nama,
                'jabatan' => $row->employee?->jabatan,
                'tanggal' => $row->tanggal?->format('Y-m-d'),
                'tipe' => $row->tipe,
                'jam_masuk' => substr((string) $row->jam_masuk, 0, 5),
                'jam_keluar' => substr((string) $row->jam_keluar, 0, 5),
                'overtime_total' => (float) $row->overtime_total,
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
