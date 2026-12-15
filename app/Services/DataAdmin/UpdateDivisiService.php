<?php

namespace App\Services\DataAdmin;

use App\Models\EmployeeDivisi;

class UpdateDivisiService
{
    /**
     * Update an existing employee divisi.
     */
    public function handle(EmployeeDivisi $divisi, array $data): EmployeeDivisi
    {
        $divisi->nama = trim((string) $data['nama']);
        $divisi->save();

        return $divisi;
    }
}
