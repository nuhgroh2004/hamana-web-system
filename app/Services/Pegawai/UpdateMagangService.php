<?php

namespace App\Services\Pegawai;

use App\Models\Intern;

class UpdateMagangService
{
    public function handle(Intern $intern, array $data): Intern
    {
        $intern->update([
            'nim' => trim($data['nim']),
            'nama' => mb_strtoupper(trim($data['nama'])),
            'email' => mb_strtolower(trim($data['email'])),
            'no_telp' => trim($data['no_telp']),
            'departemen' => trim($data['departemen']),
            'divisi' => trim($data['divisi']),
            'status' => $data['status'],
            'sekolah_universitas' => trim($data['sekolah_universitas']),
            'tanggal_gabung' => $data['tanggal_gabung'],
            'tanggal_keluar' => $data['tanggal_keluar'],
            'uang_saku' => (int) $data['uang_saku'],
        ]);

        return $intern->fresh();
    }
}
