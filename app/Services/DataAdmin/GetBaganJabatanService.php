<?php

namespace App\Services\DataAdmin;

use App\Models\BaganJabatan;
use App\Models\Employee;

class GetBaganJabatanService
{
    /**
     * Return the position chart tree with placed employees.
     */
    public function handle(): ?array
    {
        $nodes = BaganJabatan::query()
            ->with(['employees' => fn ($query) => $query->orderBy('employees.nama')])
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $byParent = $nodes->groupBy(fn (BaganJabatan $node) => $node->parent_id ?? 0);

        $build = function (BaganJabatan $node) use (&$build, $byParent): array {
            return [
                'id' => $node->id,
                'nama' => $node->nama,
                'employees' => $node->employees
                    ->map(fn (Employee $employee) => [
                        'id' => $employee->id,
                        'nama' => $employee->nama,
                    ])
                    ->all(),
                'children' => $byParent->get($node->id, collect())
                    ->map(fn (BaganJabatan $child) => $build($child))
                    ->all(),
            ];
        };

        $root = $byParent->get(0)?->first();

        return $root ? $build($root) : null;
    }
}
