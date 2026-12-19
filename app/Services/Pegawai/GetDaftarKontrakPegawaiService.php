<?php

namespace App\Services\Pegawai;

use App\Models\Employee;
use Carbon\CarbonInterface;

class GetDaftarKontrakPegawaiService
{
    public function __construct(
        private readonly GetDaftarMagangService $getDaftarMagang,
        private readonly GetDaftarOutsourcingService $getDaftarOutsourcing,
    ) {}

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

            $isKontrak = ! empty($employee->durasi_pkwt)
                || $profile?->tanggal_keluar !== null;

            if ($isKontrak) {
                $row['sisa_kontrak'] = $this->rentang(
                    $profile?->tanggal_gabung,
                    $profile?->tanggal_keluar,
                );
                $groups['kontrak'][] = $row;
            } else {
                $groups['tetap'][] = $row;
            }
        }

        $groups['outsourcing'] = $this->getDaftarOutsourcing->handle();
        $groups['magang'] = $this->getDaftarMagang->handle();

        return $groups;
    }

    /**
     * Period between two dates, in months and days.
     */
    private function rentang(?CarbonInterface $mulai, ?CarbonInterface $selesai): ?string
    {
        if (! $mulai || ! $selesai || $selesai->lt($mulai)) {
            return null;
        }

        $diff = $mulai->diff($selesai);

        return (($diff->y * 12) + $diff->m).' bulan '.$diff->d.' hari';
    }
}
