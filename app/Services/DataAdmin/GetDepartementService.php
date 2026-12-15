<?php

namespace App\Services\DataAdmin;

use App\Models\EmployeeDepartement;

class GetDepartementService
{
    /**
     * Return every employee departement that matches the search.
     */
    public function handle(array $filters): array
    {
        $query = EmployeeDepartement::query();

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where('nama', 'like', '%'.$search.'%');
        }

        return [
            'data' => $query->orderBy('nama')->get()
                ->map(fn (EmployeeDepartement $departement) => [
                    'id' => $departement->id,
                    'nama' => $departement->nama,
                ])
                ->all(),
        ];
    }
}
