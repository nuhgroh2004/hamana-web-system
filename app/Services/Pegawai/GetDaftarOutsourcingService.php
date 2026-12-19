<?php

namespace App\Services\Pegawai;

use App\Models\Outsourcing;

class GetDaftarOutsourcingService
{
    /**
     * Return the outsourcing list for the contract page.
     */
    public function handle(): array
    {
        return Outsourcing::query()
            ->orderBy('nama')
            ->get()
            ->map(fn (Outsourcing $outsourcing) => [
                'id' => $outsourcing->id,
                'no_ktp' => $outsourcing->no_ktp,
                'nama' => $outsourcing->nama,
                'email' => $outsourcing->email,
                'no_telp' => $outsourcing->no_telp,
                'departemen' => $outsourcing->departemen,
                'divisi' => $outsourcing->divisi,
                'status' => $outsourcing->status,
                'aktif' => $outsourcing->status === 'Aktif',
            ])
            ->all();
    }
}
