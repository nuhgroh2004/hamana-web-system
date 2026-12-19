<?php

namespace App\Services\Pegawai;

use App\Models\Outsourcing;

class UpdateOutsourcingService
{
    public function handle(Outsourcing $outsourcing, array $data): Outsourcing
    {
        $outsourcing->update([
            'no_ktp' => trim($data['no_ktp']),
            'nama' => mb_strtoupper(trim($data['nama'])),
            'email' => mb_strtolower(trim($data['email'])),
            'no_telp' => trim($data['no_telp']),
            'departemen' => trim($data['departemen']),
            'divisi' => trim($data['divisi']),
            'status' => $data['status'],
        ]);

        return $outsourcing->fresh();
    }
}
