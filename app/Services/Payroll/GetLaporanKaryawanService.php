<?php

namespace App\Services\Payroll;

use App\Models\Employee;

class GetLaporanKaryawanService
{
    /**
     * Daftar karyawan aktif untuk halaman laporan, diurutkan sesuai abjad nama.
     *
     * @return list<array{nik: string, nama: string, posisi: string|null, rekening_mandiri: string|null}>
     */
    public function handle(): array
    {
        return Employee::query()
            ->where('status_pegawai', 'Aktif')
            ->with('profile:employee_id,rekening_mandiri')
            ->orderBy('nama')
            ->get(['nik', 'nama', 'posisi'])
            ->map(fn (Employee $employee) => [
                'nik' => $employee->nik,
                'nama' => $employee->nama,
                'posisi' => $employee->posisi,
                'rekening_mandiri' => $employee->profile?->rekening_mandiri,
            ])
            ->all();
    }
}
