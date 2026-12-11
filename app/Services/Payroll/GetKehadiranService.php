<?php

namespace App\Services\Payroll;

use App\Models\AttendanceEntry;
use App\Models\Employee;

class GetKehadiranService
{
    /**
     * Karyawan aktif beserta jumlah kehadirannya pada satu periode, ditambah
     * karyawan nonaktif yang belum ditambahkan ke periode tersebut.
     */
    public function handle(int $bulan, int $tahun): array
    {
        $entri = AttendanceEntry::query()
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->get()
            ->keyBy('employee_id');

        $pegawai = Employee::query()
            ->forDataPegawai()
            ->where(fn ($query) => $query
                ->where('status_pegawai', Employee::STATUS_AKTIF)
                ->orWhereIn('id', $entri->keys()))
            ->orderBy('nama')
            ->get(['id', 'nik', 'nama', 'jabatan', 'status_pegawai']);

        return [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'data' => $pegawai->map(fn (Employee $employee) => [
                'employee_id' => $employee->id,
                'nik' => $employee->nik,
                'nama' => $employee->nama,
                'jabatan' => $employee->jabatan,
                'aktif' => $employee->isAktif(),
                'entry_id' => $entri->get($employee->id)?->id,
                'jumlah' => (int) ($entri->get($employee->id)?->jumlah ?? 0),
                'input' => $entri->get($employee->id)?->updated_at?->format('Y-m-d H:i:s'),
            ])->all(),
            'nonaktif' => Employee::query()
                ->forDataPegawai()
                ->where('status_pegawai', '!=', Employee::STATUS_AKTIF)
                ->whereNotIn('id', $entri->keys())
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
