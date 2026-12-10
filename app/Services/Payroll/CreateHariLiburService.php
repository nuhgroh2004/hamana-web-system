<?php

namespace App\Services\Payroll;

use App\Models\Holiday;

class CreateHariLiburService
{
    /**
     * @param  array{tanggal: string, nama: string}  $data
     */
    public function handle(array $data): Holiday
    {
        return Holiday::create([
            'tanggal' => $data['tanggal'],
            'nama' => trim($data['nama']),
        ]);
    }
}
