<?php

namespace App\Services\Payroll;

use App\Models\GolonganBpjs;

class GetGolonganBpjsService
{
    /**
     * @return list<array<string, mixed>>
     */
    public function handle(): array
    {
        return GolonganBpjs::query()
            ->orderByRaw('LENGTH(kode), kode')
            ->get()
            ->map(fn (GolonganBpjs $row) => [
                'id' => $row->id,
                'kode' => $row->kode,
                'nama' => $row->nama,
                'jkk' => $row->jkk,
                'jkm' => $row->jkm,
                'jht' => $row->jht,
                'jp' => $row->jp,
                'reg' => $row->reg,
                'keterangan' => (string) $row->keterangan,
            ])
            ->all();
    }
}
