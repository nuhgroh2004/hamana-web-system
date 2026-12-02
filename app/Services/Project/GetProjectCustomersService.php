<?php

namespace App\Services\Project;

use App\Models\ProjectCustomer;
use App\Models\ProjectType;

class GetProjectCustomersService
{
    /**
     * Return every customer of the given type.
     */
    public function handle(ProjectType $type): array
    {
        // Jangan ikut memuat kolom sheet yang bisa besar.
        return $type->customers()
            ->select('id', 'project_type_id', 'nama', 'deskripsi', 'created_at', 'updated_at')
            ->orderBy('nama')
            ->get()
            ->map(fn (ProjectCustomer $customer) => [
                'id' => $customer->id,
                'nama' => $customer->nama,
                'deskripsi' => $customer->deskripsi,
                'created_at' => $customer->created_at?->toIso8601String(),
                'updated_at' => $customer->updated_at?->toIso8601String(),
            ])
            ->all();
    }
}
