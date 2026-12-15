<?php

namespace App\Services\DataAdmin;

use App\Models\EmployeeDivisi;

class DeleteDivisiService
{
    /**
     * Delete an employee divisi.
     */
    public function handle(EmployeeDivisi $divisi): void
    {
        $divisi->delete();
    }
}
