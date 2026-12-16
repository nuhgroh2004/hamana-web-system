<?php

namespace App\Services\DataAdmin;

use App\Models\EmployeeJabatan;

class GetJabatanOptionsService
{
    /**
     * Return every job title name for select options.
     */
    public function handle(): array
    {
        return EmployeeJabatan::query()
            ->orderBy('nama')
            ->pluck('nama')
            ->all();
    }
}
