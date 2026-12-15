<?php

namespace App\Services\DataAdmin;

use App\Models\EmployeeDivisi;

class GetDivisiService
{
    /**
     * Return every divisi of one departement that matches the search.
     */
    public function handle(array $filters): array
    {
        $query = EmployeeDivisi::query()
            ->where('departement_id', (int) ($filters['departement_id'] ?? 0));

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where('nama', 'like', '%'.$search.'%');
        }

        return [
            'data' => $query->orderBy('nama')->get()
                ->map(fn (EmployeeDivisi $divisi) => [
                    'id' => $divisi->id,
                    'nama' => $divisi->nama,
                ])
                ->all(),
        ];
    }
}
