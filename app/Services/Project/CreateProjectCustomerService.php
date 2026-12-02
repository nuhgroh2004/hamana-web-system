<?php

namespace App\Services\Project;

use App\Models\ProjectCustomer;
use App\Models\ProjectType;

class CreateProjectCustomerService
{
    /**
     * Create a customer under the given type.
     */
    public function handle(ProjectType $type, array $data): ProjectCustomer
    {
        $deskripsi = trim((string) ($data['deskripsi'] ?? ''));

        return $type->customers()->create([
            'nama' => trim((string) $data['nama']),
            'deskripsi' => $deskripsi === '' ? null : $deskripsi,
        ]);
    }
}
