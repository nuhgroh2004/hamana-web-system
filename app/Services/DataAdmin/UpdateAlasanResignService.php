<?php

namespace App\Services\DataAdmin;

use App\Models\EmployeeAlasanResign;

class UpdateAlasanResignService
{
    /**
     * Update an existing resign reason.
     */
    public function handle(EmployeeAlasanResign $alasanResign, array $data): EmployeeAlasanResign
    {
        $alasanResign->nama = trim((string) $data['nama']);
        $alasanResign->save();

        return $alasanResign;
    }
}
