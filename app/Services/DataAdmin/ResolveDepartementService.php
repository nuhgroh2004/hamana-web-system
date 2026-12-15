<?php

namespace App\Services\DataAdmin;

use App\Models\EmployeeDepartement;

class ResolveDepartementService
{
    /**
     * Resolve one departement or abort with 404 when it does not exist.
     */
    public function handle(int $id): EmployeeDepartement
    {
        return EmployeeDepartement::query()->findOrFail($id);
    }
}
