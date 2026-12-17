<?php

namespace App\Services\Payroll;

use App\Models\Employee;

class GetDaftarPayrollPegawaiService
{
    /**
     * Daftar pegawai beserta data payroll-nya. Field yang belum ada dikirim null.
     */
    public function handle(): array
    {
        $employees = Employee::query()
            ->forDataPegawai()
            ->with(['profile', 'payroll'])
            ->orderBy('nama')
            ->get();

        return [
            'data' => $employees->map(fn (Employee $employee) => $this->baris($employee))->all(),
            'counts' => [
                'aktif' => $employees->filter(fn (Employee $employee) => $employee->isAktif())->count(),
                'nonaktif' => $employees->reject(fn (Employee $employee) => $employee->isAktif())->count(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function baris(Employee $employee): array
    {
        $profile = $employee->profile;
        $payroll = $employee->payroll;

        return [
            'id' => $employee->id,
            'nama' => $employee->nama,
            'email' => $profile?->email,
            'nik' => $employee->nik,
            'rek' => $profile?->rekening_mandiri,
            'aktif' => $employee->isAktif(),
            'gaji' => $payroll?->gaji_pokok,
            'tlp' => $profile?->no_hp_1,
            'gol' => trim(($employee->golongan ?? '').' '.($employee->jabatan ?? '')),
            'bpjs' => $payroll?->golongan_bpjs,
            'no' => $profile?->bpjs_ketenagakerjaan,
            'prof' => $payroll?->tunjangan_profesional,
            'pos' => $payroll?->tunjangan_jabatan,
            'ext' => $payroll?->tunjangan_external,
            'add' => $payroll?->add_job,
            'trans' => $payroll?->transport_per_hari,
            'lunch' => $payroll?->makan_per_hari,
            'perf' => $payroll?->performance,
            'kop' => $payroll?->simpanan_koperasi,
            'ktp' => $profile?->no_ktp,
            'npwp' => $profile?->npwp,
            'gpajak' => $profile?->code_grup_pajak,
            'gnikah' => $profile?->code_grup_status_nikah,
            'spajak' => $profile?->code_status_pajak,
            'dept' => $profile?->departemen,
            'dep1' => $payroll?->dependent_1,
            'dep2' => $payroll?->dependent_2,
            'dep3' => $payroll?->dependent_3,
            'dep1_aktif' => $payroll?->dependent_1_aktif,
            'dep2_aktif' => $payroll?->dependent_2_aktif,
            'dep3_aktif' => $payroll?->dependent_3_aktif,
        ];
    }
}
