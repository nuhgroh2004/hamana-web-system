<?php

namespace App\Services\BomProject;

use App\Models\BomProjectCustomer;
use App\Models\BomProjectType;

class CreateBomProjectCustomerService
{
    /**
     * Create a customer under the given type.
     */
    public function handle(BomProjectType $type, array $data): BomProjectCustomer
    {
        $deskripsi = trim((string) ($data['deskripsi'] ?? ''));

        return $type->customers()->create([
            'nama' => trim((string) $data['nama']),
            'deskripsi' => $deskripsi === '' ? null : $deskripsi,
        ]);
    }
}
