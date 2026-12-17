<?php

namespace App\Services\DataAdmin;

use App\Models\Employee;

class GetPegawaiBaganJabatanService
{
    /**
     * Return active employees from Data Pegawai for placement in the chart.
     */
    public function handle(): array
    {
        return Employee::query()
            ->forDataPegawai()
            ->where('status_pegawai', Employee::STATUS_AKTIF)
            ->orderBy('nama')
            ->get(['id', 'nama'])
            ->map(fn (Employee $employee) => [
                'id' => $employee->id,
                'nama' => $employee->nama,
            ])
            ->all();
    }
}
