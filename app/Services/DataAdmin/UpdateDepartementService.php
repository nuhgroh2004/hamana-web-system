<?php

namespace App\Services\DataAdmin;

use App\Models\EmployeeDepartement;

class UpdateDepartementService
{
    /**
     * Update an existing employee departement.
     */
    public function handle(EmployeeDepartement $departement, array $data): EmployeeDepartement
    {
        $departement->nama = trim((string) $data['nama']);
        $departement->save();

        return $departement;
    }
}
