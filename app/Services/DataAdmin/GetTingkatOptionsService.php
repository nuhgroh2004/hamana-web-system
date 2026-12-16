<?php

namespace App\Services\DataAdmin;

use App\Models\EmployeeLevel;

class GetTingkatOptionsService
{
    /**
     * Return every employee level name for select options.
     */
    public function handle(): array
    {
        return EmployeeLevel::query()
            ->orderBy('nama')
            ->pluck('nama')
            ->all();
    }
}
