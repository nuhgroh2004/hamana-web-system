<?php

namespace App\Services\Payroll;

use App\Models\Employee;
use App\Models\PayrollRun;

class GetLaporanKenaikanGajiService
{
    /**
     * Karyawan aktif dan Take Home Pay per periode dari snapshot payroll.
     *
     * @return array{
     *     karyawan: list<array{nik: string, nama: string, divisi: string|null}>,
     *     thp: array<string, array<string, float>>
     * }
     */
    public function handle(): array
    {
        $karyawan = Employee::query()
            ->where('status_pegawai', 'Aktif')
            ->orderBy('nama')
            ->get(['nik', 'nama', 'divisi'])
            ->map(fn (Employee $employee) => [
                'nik' => $employee->nik,
                'nama' => $employee->nama,
                'divisi' => $employee->divisi,
            ])
            ->all();

        $thp = PayrollRun::query()
            ->where('status', 'generated')
            ->with(['items' => fn ($query) => $query->select('id', 'payroll_run_id', 'nik', 'net_salary')])
            ->get(['id', 'bulan', 'tahun'])
            ->mapWithKeys(fn (PayrollRun $run) => [
                sprintf('%04d-%02d', $run->tahun, $run->bulan) => $run->items
                    ->mapWithKeys(fn ($item) => [$item->nik => (float) $item->net_salary])
                    ->all(),
            ])
            ->all();

        return ['karyawan' => $karyawan, 'thp' => $thp];
    }
}
