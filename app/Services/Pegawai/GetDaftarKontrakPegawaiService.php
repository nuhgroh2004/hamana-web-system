<?php

namespace App\Services\Pegawai;

use App\Models\Employee;
use Carbon\CarbonInterface;

class GetDaftarKontrakPegawaiService
{
    /**
     * Return employee lists grouped by employment type for the contract page.
     */
    public function handle(): array
    {
        $groups = [
            'tetap' => [],
            'kontrak' => [],
            'outsourcing' => [],
            'magang' => [],
        ];

        $employees = Employee::query()
            ->forDataPegawai()
            ->with('profile')
            ->orderBy('nama')
            ->get();

        foreach ($employees as $employee) {
            $profile = $employee->profile;

            $row = [
                'id' => $employee->id,
                'nik' => $employee->nik,
                'nama' => $employee->nama,
                'jabatan' => $employee->jabatan,
                'departemen' => $profile?->departemen,
                'divisi' => $employee->divisi,
                'tanggal_bergabung' => $profile?->tanggal_gabung?->format('d/m/Y'),
                'status' => $employee->status_pegawai,
                'aktif' => $employee->isAktif(),
                'tanggal_keluar' => $profile?->tanggal_keluar?->format('d/m/Y'),
                'durasi_pkwt' => $employee->durasi_pkwt,
            ];

            if (! empty($employee->durasi_pkwt)) {
                $row['sisa_kontrak'] = $this->sisaKontrak(
                    $profile?->tanggal_gabung,
                    $profile?->tanggal_keluar,
                );
                $groups['kontrak'][] = $row;
            } else {
                $groups['tetap'][] = $row;
            }
        }

        return $groups;
    }

    /**
     * Contract period from the join date to the exit date, in months and days.
     */
    private function sisaKontrak(?CarbonInterface $masuk, ?CarbonInterface $keluar): ?string
    {
        if (! $masuk || ! $keluar || $keluar->lt($masuk)) {
            return null;
        }

        $diff = $masuk->diff($keluar);

        return (($diff->y * 12) + $diff->m).' bulan '.$diff->d.' hari';
    }
}
