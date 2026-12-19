<?php

namespace App\Services\Pegawai;

use App\Models\Outsourcing;

class CreateOutsourcingService
{
    public function handle(array $data): Outsourcing
    {
        return Outsourcing::query()->create([
            'no_ktp' => trim($data['no_ktp']),
            'nama' => mb_strtoupper(trim($data['nama'])),
            'email' => mb_strtolower(trim($data['email'])),
            'no_telp' => trim($data['no_telp']),
            'departemen' => trim($data['departemen']),
            'divisi' => trim($data['divisi']),
            'status' => $data['status'],
        ]);
    }
}
