<?php

namespace App\Services\DataAdmin;

use App\Models\EmployeeDivisi;

class CreateDivisiService
{
    /**
     * Create a new divisi under a departement.
     */
    public function handle(array $data): EmployeeDivisi
    {
        return EmployeeDivisi::query()->create([
            'departement_id' => (int) $data['departement_id'],
            'nama' => trim((string) $data['nama']),
        ]);
    }
}
