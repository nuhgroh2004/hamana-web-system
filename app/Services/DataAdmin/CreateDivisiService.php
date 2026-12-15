<?php

namespace App\Services\DataAdmin;

use App\Models\EmployeeDivisi;

class CreateDivisiService
{
    /**
     * Create a new employee divisi.
     */
    public function handle(array $data): EmployeeDivisi
    {
        return EmployeeDivisi::query()->create([
            'nama' => trim((string) $data['nama']),
        ]);
    }
}
