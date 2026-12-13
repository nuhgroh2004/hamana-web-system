<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\LainLain;

class GetLainLainService
{
    /**
     * Data tunjangan lain-lain beserta daftar pegawai untuk formulir.
     */
    public function handle(): array
    {
        $rows = LainLain::query()
            ->with('employee:id,nik,nama,jabatan')
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->orderBy('employee_id')
            ->get();

        return [
            'data' => $rows->map(fn (LainLain $row) => [
                'id' => $row->id,
                'pegawai_id' => $row->employee_id,
                'nik' => $row->employee?->nik,
                'nama' => $row->employee?->nama,
                'jabatan' => $row->employee?->jabatan,
                'bulan' => $row->bulan,
                'tahun' => $row->tahun,
                'project' => (float) $row->project,
                'kompensasi' => (float) $row->kompensasi,
                'others' => (float) $row->others,
                'thr' => (float) $row->thr,
                'bonus' => (float) $row->bonus,
                'ket_project' => $row->ket_project,
                'ket_kompensasi' => $row->ket_kompensasi,
                'ket_others' => $row->ket_others,
                'ket_thr' => $row->ket_thr,
                'ket_bonus' => $row->ket_bonus,
                // Waktu simpan terakhir, karena periode yang sudah ada diperbarui.
                'input' => $row->updated_at?->format('Y-m-d H:i:s'),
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
