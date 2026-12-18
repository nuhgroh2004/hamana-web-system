<?php

namespace App\Services\DataAdmin;

use App\Models\EmployeeAlasanResign;

class GetAlasanResignService
{
    /**
     * Return every resign reason that matches the search.
     */
    public function handle(array $filters): array
    {
        $query = EmployeeAlasanResign::query();

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where('nama', 'like', '%'.$search.'%');
        }

        return [
            'data' => $query->orderBy('nama')->get()
                ->map(fn (EmployeeAlasanResign $alasanResign) => [
                    'id' => $alasanResign->id,
                    'nama' => $alasanResign->nama,
                ])
                ->all(),
        ];
    }
}
