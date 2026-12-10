<?php

namespace App\Services\Payroll;

use App\Models\Holiday;

class UpdateHariLiburService
{
    /**
     * @param  array{tanggal: string, nama: string}  $data
     */
    public function handle(Holiday $holiday, array $data): Holiday
    {
        $holiday->update([
            'tanggal' => $data['tanggal'],
            'nama' => trim($data['nama']),
        ]);

        return $holiday;
    }
}
