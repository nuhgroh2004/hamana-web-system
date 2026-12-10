<?php

namespace App\Services\Payroll;

use App\Models\Holiday;

class GetHariLiburService
{
    /**
     * Semua hari libur, urut tanggal. Tanpa pagination.
     *
     * @return list<array{id: int, tanggal: string, nama: string}>
     */
    public function handle(): array
    {
        return Holiday::query()
            ->orderBy('tanggal')
            ->get()
            ->map(fn (Holiday $holiday) => [
                'id' => $holiday->id,
                'tanggal' => $holiday->tanggal->toDateString(),
                'nama' => $holiday->nama,
            ])
            ->all();
    }
}
