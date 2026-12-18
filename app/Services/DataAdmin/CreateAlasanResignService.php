<?php

namespace App\Services\DataAdmin;

use App\Models\EmployeeAlasanResign;

class CreateAlasanResignService
{
    /**
     * Create a new resign reason.
     */
    public function handle(array $data): EmployeeAlasanResign
    {
        return EmployeeAlasanResign::query()->create([
            'nama' => trim((string) $data['nama']),
        ]);
    }
}
