<?php

namespace App\Services\DataAdmin;

use App\Models\EmployeeDepartement;

class DeleteDepartementService
{
    /**
     * Delete an employee departement.
     */
    public function handle(EmployeeDepartement $departement): void
    {
        $departement->delete();
    }
}
