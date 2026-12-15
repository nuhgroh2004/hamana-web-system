<?php

namespace App\Services\DataAdmin;

use App\Models\EmployeeDepartement;

class CreateDepartementService
{
    /**
     * Create a new employee departement.
     */
    public function handle(array $data): EmployeeDepartement
    {
        return EmployeeDepartement::query()->create([
            'nama' => trim((string) $data['nama']),
        ]);
    }
}
