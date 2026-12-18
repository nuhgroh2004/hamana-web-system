<?php

namespace App\Services\DataAdmin;

use App\Models\EmployeeAlasanResign;

class DeleteAlasanResignService
{
    /**
     * Delete a resign reason.
     */
    public function handle(EmployeeAlasanResign $alasanResign): void
    {
        $alasanResign->delete();
    }
}
